<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\AttendanceWorker;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\HrDocument;
use Carbon\Carbon;

class EmployeeWorkHoursService
{
    public const RETENTION_MONTHS = 6;

    /**
     * Son 6 ayın siyahısını (cari ay daxil) qaytarır.
     */
    public function getAvailableMonths(): array
    {
        $months = [];
        $cursor = Carbon::now()->startOfMonth();

        for ($i = 0; $i < self::RETENTION_MONTHS; $i++) {
            $m = (clone $cursor)->subMonths($i);
            $months[] = [
                'value' => $m->format('Y-m'),
                'label' => $this->azMonthName($m->month) . ' ' . $m->year,
            ];
        }

        return $months;
    }

    /**
     * İşçinin seçilmiş ay üzrə tam iş saatı analizini hesablayır:
     * 1) Standart Aylıq Norma (işçinin başlama-bitmə saatı - həftəlik off günləri)
     * 2) Smenlər Üzrə Plan Saatı (QR / Tabeldəki smenlərin cəmi)
     * 3) Faktiki İşlənmiş Saat (smen daxili, qısa ayrılmalar çıxılmaqla)
     * + Tez gəlmə, Artıq qalma (overtime), Gecikmə/Tez çıxma (Üzrlü/Üzrsüz), Fasilə və Gün-gün cədvəl.
     */
    public function buildMonthlyReport(Employee $employee, ?string $requestedMonth = null): array
    {
        $availableMonths = $this->getAvailableMonths();
        $allowedValues = array_column($availableMonths, 'value');

        $selectedMonth = ($requestedMonth && in_array($requestedMonth, $allowedValues, true))
            ? $requestedMonth
            : $availableMonths[0]['value'];

        $monthStart = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
        $monthEnd = (clone $monthStart)->endOfMonth();
        $daysInMonth = $monthStart->daysInMonth;

        // 1. Standart Aylıq Norma
        $standardNorm = $this->calculateStandardNorm($employee, $monthStart, $daysInMonth);

        // QR AttendanceWorker bağlantısı
        $portalWorkerId = $employee->portal_worker_id ?: $employee->id;
        $attWorker = AttendanceWorker::where('portal_worker_id', $portalWorkerId)->first();
        if (!$attWorker && !empty($employee->registered_device_uuid)) {
            $attWorker = AttendanceWorker::where('registered_device_uuid', $employee->registered_device_uuid)->first();
        }

        // Seçilmiş ayın tabel cədvəlləri
        $schedules = EmployeeSchedule::with('timeType')
            ->where('employee_id', $employee->id)
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()
            ->keyBy(fn (EmployeeSchedule $s) => $s->date->toDateString());

        // Seçilmiş ayın QR logları (gecədən keçən çıxışları da tutmaq üçün +1 gün əlavə oxunur)
        $logsByDate = collect();
        if ($attWorker) {
            $extendedEnd = (clone $monthEnd)->addDay()->toDateString();
            $rawLogs = AttendanceLog::with(['branch', 'timeType'])
                ->where('worker_id', $attWorker->id)
                ->where('status', 'success')
                ->whereBetween('date', [$monthStart->toDateString(), $extendedEnd])
                ->orderBy('scanned_at')
                ->get();

            $logsByDate = $this->groupLogsByLogicalDate($rawLogs, $monthStart->toDateString(), $monthEnd->toDateString());
        }

        // Seçilmiş ay üzrə təsdiqlənmiş saatlıq icazələr (Variant A: real işlənən ayrı, icazə ayrı görünür)
        $hourlyLeavesByDate = HrDocument::where('employee_id', $employee->id)
            ->where('type', HrDocument::TYPE_LEAVE)
            ->where('sub_type', 'hourly_leave')
            ->where('status', HrDocument::STATUS_APPROVED)
            ->whereDate('start_date', '>=', $monthStart->toDateString())
            ->whereDate('start_date', '<=', $monthEnd->toDateString())
            ->get()
            ->groupBy(fn (HrDocument $d) => $d->start_date->toDateString());

        // Bütün aktiv tarixləri birləşdir (smen, QR və ya saatlıq icazə qeydi olan günlər)
        $allDates = $schedules->keys()
            ->merge($logsByDate->keys())
            ->merge($hourlyLeavesByDate->keys())
            ->unique()
            ->sortDesc()
            ->values();

        $shiftPlanMinutes = 0;
        $shiftPlanDays = 0;
        $shiftBreakdown = [];

        $actualWorkedMinutes = 0;
        $workedDaysCount = 0;
        $missingCheckoutDays = 0;

        $earlyArrivalMinutes = 0;
        $earlyArrivalDays = 0;

        $overtimeMinutes = 0;
        $overtimeDays = 0;

        $lateMinutesTotal = 0;
        $lateDays = 0;
        $earlyLeaveMinutesTotal = 0;
        $earlyLeaveDays = 0;
        $excusedCount = 0;
        $unexcusedCount = 0;

        $breakMinutesTotal = 0;
        $breakCount = 0;

        $hourlyLeaveMinutesTotal = 0;
        $hourlyLeaveCount = 0;

        $dailyRows = [];

        foreach ($allDates as $dateStr) {
            $dayCarbon = Carbon::parse($dateStr);
            $schedule = $schedules->get($dateStr);
            $dayLogs = $logsByDate->get($dateStr, collect());

            $firstCheckIn = $dayLogs->where('type', 'check_in')->sortBy('scanned_at')->first();
            $nextDayStr = (clone $dayCarbon)->addDay()->toDateString();

            // Yalnız bu girişdən SONRA vurulmuş, 18 saatdan az davam edən və növbəti gün 07:00-ı keçməyən çıxışlar etibarlıdır
            // (Əvvəlki gün çıxışı unudub növbəti gün axşam vurulan 24-28 saatlıq yanlış qeydlər hesabatı pozmur)
            $lastCheckOut = null;
            if ($firstCheckIn && $firstCheckIn->scanned_at) {
                $lastCheckOut = $dayLogs
                    ->where('type', 'check_out')
                    ->filter(function (AttendanceLog $out) use ($firstCheckIn, $dateStr, $nextDayStr) {
                        if (!$out->scanned_at || !$out->scanned_at->gt($firstCheckIn->scanned_at)) {
                            return false;
                        }
                        if ($firstCheckIn->scanned_at->diffInMinutes($out->scanned_at) > AttendanceWorker::MAX_SESSION_HOURS * 60) {
                            return false;
                        }
                        $outDate = $out->scanned_at->toDateString();
                        if ($outDate > $dateStr) {
                            return $outDate === $nextDayStr && $out->scanned_at->hour < AttendanceWorker::OVERNIGHT_CUTOFF_HOUR;
                        }
                        return true;
                    })
                    ->sortByDesc('scanned_at')
                    ->first();
            }

            $breakInLogs = $dayLogs->where('type', 'break_in');
            $breakOutLogs = $dayLogs->where('type', 'break_out');

            $timeType = $schedule?->timeType ?: $firstCheckIn?->timeType;
            $shiftName = $timeType?->name;

            if ($shiftName) {
                $shiftBreakdown[$shiftName] = ($shiftBreakdown[$shiftName] ?? 0) + 1;
            }

            // Gözlənilən smen pəncərəsi [start, end]
            $windowStart = null;
            $windowEnd = null;
            $planMinutesForDay = 0;
            $windowSource = null;

            if ($timeType && $timeType->has_time) {
                $resolved = $timeType->resolveScheduleForDate($dayCarbon);
                if ($resolved && !empty($resolved['start_time']) && !empty($resolved['end_time'])) {
                    [$windowStart, $windowEnd] = $this->buildWindowCarbons($dayCarbon, $resolved['start_time'], $resolved['end_time']);
                    $planMinutesForDay = (int) $windowStart->diffInMinutes($windowEnd);
                    $windowSource = 'shift';
                }
            } elseif ($firstCheckIn && ($empWindow = $employee->resolveWorkTimesForDate($dayCarbon))) {
                [$windowStart, $windowEnd] = $this->buildWindowCarbons($dayCarbon, $empWindow['start_time'], $empWindow['end_time']);
                $planMinutesForDay = (int) $windowStart->diffInMinutes($windowEnd);
                $windowSource = 'employee_fixed';
            }

            if ($windowSource === 'shift' && $planMinutesForDay > 0) {
                $shiftPlanMinutes += $planMinutesForDay;
                $shiftPlanDays++;
            }

            // Fasilə (qısa ayrılmalar)
            $dayBreakMinutes = (int) $breakInLogs->sum('break_minutes');
            $dayBreakReasons = $breakOutLogs->pluck('reason')->filter()->values()->all();
            if ($dayBreakMinutes > 0 || $breakOutLogs->isNotEmpty()) {
                $breakMinutesTotal += $dayBreakMinutes;
                $breakCount += max($breakInLogs->count(), $breakOutLogs->count());
            }

            // Təsdiqlənmiş saatlıq icazələr (real iş saatına toxunmadan ayrıca qeyd edilir)
            $dayHourlyLeaves = $hourlyLeavesByDate->get($dateStr, collect());
            $dayHourlyLeaveMinutes = (int) round($dayHourlyLeaves->sum(fn (HrDocument $d) => ((float) ($d->hours_count ?? 0)) * 60));
            $dayHourlyLeaveReasons = $dayHourlyLeaves->pluck('description')->filter()->values()->all();
            if ($dayHourlyLeaves->isNotEmpty()) {
                $hourlyLeaveMinutesTotal += $dayHourlyLeaveMinutes;
                $hourlyLeaveCount += $dayHourlyLeaves->count();
            }

            // Gecikmə / Tez çıxma / Tez gəlmə / Artıq qalma / Smen daxili faktiki saat
            $dayWorkedMinutes = 0;
            $dayEarlyArrival = 0;
            $dayOvertime = 0;
            $dayLate = (int) ($firstCheckIn?->late_minutes ?? 0);
            $dayEarlyLeave = (int) ($lastCheckOut?->early_leave_minutes ?? 0);
            $missingCheckout = false;

            if ($firstCheckIn) {
                $workedDaysCount++;
            }

            if ($firstCheckIn && !$lastCheckOut) {
                $missingCheckout = true;
                $missingCheckoutDays++;
            } elseif ($firstCheckIn && $lastCheckOut) {
                $inAt = $firstCheckIn->scanned_at->copy();
                $outAt = $lastCheckOut->scanned_at->copy();

                if ($windowStart && $windowEnd) {
                    if ($inAt->lt($windowStart)) {
                        $dayEarlyArrival = (int) $inAt->diffInMinutes($windowStart);
                    }
                    if ($outAt->gt($windowEnd)) {
                        $dayOvertime = (int) $windowEnd->diffInMinutes($outAt);
                    }
                    if ($dayEarlyLeave === 0 && $outAt->lt($windowEnd)) {
                        $dayEarlyLeave = (int) $outAt->diffInMinutes($windowEnd);
                    }

                    // Smen daxili effektiv aralıq: max(giriş, smen_başlanğıc) .. min(çıxış, smen_bitiş)
                    $effectiveIn = $inAt->gt($windowStart) ? $inAt : $windowStart;
                    $effectiveOut = $outAt->lt($windowEnd) ? $outAt : $windowEnd;

                    $withinShift = $effectiveOut->gt($effectiveIn)
                        ? (int) $effectiveIn->diffInMinutes($effectiveOut)
                        : 0;
                    $dayWorkedMinutes = max(0, $withinShift - $dayBreakMinutes);
                } else {
                    $rawMinutes = $outAt->gt($inAt) ? (int) $inAt->diffInMinutes($outAt) : 0;
                    $dayWorkedMinutes = max(0, $rawMinutes - $dayBreakMinutes);
                }

                $actualWorkedMinutes += $dayWorkedMinutes;
            }

            if ($dayEarlyArrival > 0) {
                $earlyArrivalMinutes += $dayEarlyArrival;
                $earlyArrivalDays++;
            }
            if ($dayOvertime > 0) {
                $overtimeMinutes += $dayOvertime;
                $overtimeDays++;
            }
            if ($dayLate > 0) {
                $lateMinutesTotal += $dayLate;
                $lateDays++;
            }
            if ($dayEarlyLeave > 0) {
                $earlyLeaveMinutesTotal += $dayEarlyLeave;
                $earlyLeaveDays++;
            }

            $hrReviewStatus = $firstCheckIn?->hr_review_status ?: $lastCheckOut?->hr_review_status;
            if ($hrReviewStatus === 'excused') {
                $excusedCount++;
            } elseif ($hrReviewStatus === 'unexcused') {
                $unexcusedCount++;
            }

            $isOvernightCheckout = $firstCheckIn && $lastCheckOut
                && $lastCheckOut->scanned_at->toDateString() > $dateStr;

            $dailyRows[] = [
                'date' => $dateStr,
                'date_label' => $dayCarbon->format('d.m.Y'),
                'weekday' => $this->azShortWeekday($dayCarbon->dayOfWeekIso),
                'branch_name' => $firstCheckIn?->branch_name ?: $firstCheckIn?->branch?->name,
                'shift_name' => $shiftName ?: ($windowSource === 'employee_fixed' ? 'Standart qrafik' : ($firstCheckIn ? 'İşdə' : '—')),
                'shift_window' => ($windowStart && $windowEnd)
                    ? $windowStart->format('H:i') . '–' . $windowEnd->format('H:i')
                    : null,
                'plan_minutes' => $planMinutesForDay,
                'check_in' => $firstCheckIn?->scanned_at?->format('H:i'),
                'check_out' => $lastCheckOut?->scanned_at?->format('H:i'),
                'is_overnight_checkout' => $isOvernightCheckout,
                'missing_checkout' => $missingCheckout,
                'worked_minutes' => $dayWorkedMinutes,
                'early_arrival_minutes' => $dayEarlyArrival,
                'overtime_minutes' => $dayOvertime,
                'break_minutes' => $dayBreakMinutes,
                'break_reasons' => $dayBreakReasons,
                'hourly_leave_minutes' => $dayHourlyLeaveMinutes,
                'hourly_leave_reasons' => $dayHourlyLeaveReasons,
                'late_minutes' => $dayLate,
                'early_leave_minutes' => $dayEarlyLeave,
                'hr_review_status' => $hrReviewStatus,
                'reason' => $firstCheckIn?->reason ?: $lastCheckOut?->reason,
                'has_shift_plan' => $planMinutesForDay > 0,
                'has_late_or_early' => $dayLate > 0 || $dayEarlyLeave > 0,
                'has_break' => $dayBreakMinutes > 0 || !empty($dayBreakReasons),
                'has_hourly_leave' => $dayHourlyLeaveMinutes > 0 || $dayHourlyLeaves->isNotEmpty(),
            ];
        }

        // Müqayisə bazası: smen planı varsa o, yoxdursa standart aylıq norma
        $comparisonTarget = $shiftPlanMinutes > 0
            ? $shiftPlanMinutes
            : ($standardNorm['total_minutes'] ?? 0);

        $balanceMinutes = $comparisonTarget > 0 ? ($actualWorkedMinutes - $comparisonTarget) : 0;
        $progressPct = $comparisonTarget > 0
            ? min(100, (int) round(($actualWorkedMinutes / $comparisonTarget) * 100))
            : 0;

        arsort($shiftBreakdown);

        return [
            'selected_month' => $selectedMonth,
            'selected_month_label' => $this->azMonthName($monthStart->month) . ' ' . $monthStart->year,
            'available_months' => $availableMonths,
            'att_worker' => $attWorker,
            'standard_norm' => $standardNorm,
            'shift_plan' => [
                'total_minutes' => $shiftPlanMinutes,
                'formatted' => self::formatMinutes($shiftPlanMinutes),
                'days' => $shiftPlanDays,
                'breakdown' => $shiftBreakdown,
            ],
            'actual' => [
                'total_minutes' => $actualWorkedMinutes,
                'formatted' => self::formatMinutes($actualWorkedMinutes),
                'worked_days' => $workedDaysCount,
                'missing_checkout_days' => $missingCheckoutDays,
                'comparison_target_minutes' => $comparisonTarget,
                'balance_minutes' => $balanceMinutes,
                'balance_formatted' => ($balanceMinutes >= 0 ? '+' : '-') . self::formatMinutes(abs($balanceMinutes)),
                'progress_pct' => $progressPct,
            ],
            'extras' => [
                'early_arrival_minutes' => $earlyArrivalMinutes,
                'early_arrival_formatted' => self::formatMinutes($earlyArrivalMinutes),
                'early_arrival_days' => $earlyArrivalDays,
                'overtime_minutes' => $overtimeMinutes,
                'overtime_formatted' => self::formatMinutes($overtimeMinutes),
                'overtime_days' => $overtimeDays,
                'late_minutes' => $lateMinutesTotal,
                'late_days' => $lateDays,
                'early_leave_minutes' => $earlyLeaveMinutesTotal,
                'early_leave_days' => $earlyLeaveDays,
                'excused_count' => $excusedCount,
                'unexcused_count' => $unexcusedCount,
                'break_minutes' => $breakMinutesTotal,
                'break_formatted' => self::formatMinutes($breakMinutesTotal),
                'break_count' => $breakCount,
                'hourly_leave_minutes' => $hourlyLeaveMinutesTotal,
                'hourly_leave_formatted' => self::formatMinutes($hourlyLeaveMinutesTotal),
                'hourly_leave_count' => $hourlyLeaveCount,
            ],
            'daily_rows' => $dailyRows,
        ];
    }

    /**
     * İşçinin həftəiçi / həftəsonu başlama-bitmə saatına və həftəlik off günlərinə görə aylıq normanı hesablayır.
     */
    protected function calculateStandardNorm(Employee $employee, Carbon $monthStart, int $daysInMonth): array
    {
        $weeklyOff = (int) ($employee->weekly_off_days ?? 1);
        $hasWeekdayTimes = !empty($employee->work_start_time) && !empty($employee->work_end_time);
        $hasWeekendTimes = !empty($employee->weekend_work_start_time) && !empty($employee->weekend_work_end_time);

        $totalWeekdays = 0;
        $totalWeekends = 0;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            if ((clone $monthStart)->day($d)->isWeekend()) {
                $totalWeekends++;
            } else {
                $totalWeekdays++;
            }
        }

        if ($weeklyOff <= 0) {
            $offDays = 0;
            $workingWeekdays = $totalWeekdays;
            $workingWeekends = $totalWeekends;
        } elseif ($weeklyOff === 2) {
            // Həftədə 2 off = həmin aydakı faktiki Şənbə + Bazar günləri
            $offDays = $totalWeekends;
            $workingWeekdays = $totalWeekdays;
            $workingWeekends = 0;
        } else {
            $offDays = (int) floor($daysInMonth / 7) * $weeklyOff;
            // Filial standartında off günləri adətən həftəiçindən çıxılır
            $workingWeekdays = max(0, $totalWeekdays - $offDays);
            $overflowOff = max(0, $offDays - $totalWeekdays);
            $workingWeekends = max(0, $totalWeekends - $overflowOff);
        }

        $workingDays = $workingWeekdays + $workingWeekends;

        if (!$hasWeekdayTimes) {
            return [
                'is_configured' => false,
                'has_weekend_times' => false,
                'weekly_off_days' => $weeklyOff,
                'off_days' => $offDays,
                'working_days' => $workingDays,
                'working_weekdays' => $workingWeekdays,
                'working_weekends' => $workingWeekends,
                'daily_minutes' => null,
                'total_minutes' => null,
                'formatted' => null,
                'window_label' => null,
                'weekend_window_label' => null,
            ];
        }

        [$start, $end] = $this->buildWindowCarbons($monthStart, $employee->work_start_time, $employee->work_end_time);
        $weekdayDailyMinutes = (int) $start->diffInMinutes($end);

        if ($hasWeekendTimes) {
            [$wStart, $wEnd] = $this->buildWindowCarbons($monthStart, $employee->weekend_work_start_time, $employee->weekend_work_end_time);
            $weekendDailyMinutes = (int) $wStart->diffInMinutes($wEnd);
            $weekendWindowLabel = $wStart->format('H:i') . '–' . $wEnd->format('H:i');
        } else {
            $weekendDailyMinutes = $weekdayDailyMinutes;
            $weekendWindowLabel = null;
        }

        $totalMinutes = ($workingWeekdays * $weekdayDailyMinutes) + ($workingWeekends * $weekendDailyMinutes);

        return [
            'is_configured' => true,
            'has_weekend_times' => $hasWeekendTimes && $workingWeekends > 0,
            'weekly_off_days' => $weeklyOff,
            'off_days' => $offDays,
            'working_days' => $workingDays,
            'working_weekdays' => $workingWeekdays,
            'working_weekends' => $workingWeekends,
            'daily_minutes' => $weekdayDailyMinutes,
            'daily_formatted' => self::formatMinutes($weekdayDailyMinutes),
            'weekend_daily_minutes' => $weekendDailyMinutes,
            'weekend_daily_formatted' => self::formatMinutes($weekendDailyMinutes),
            'total_minutes' => $totalMinutes,
            'formatted' => self::formatMinutes($totalMinutes),
            'window_label' => $start->format('H:i') . '–' . $end->format('H:i'),
            'weekend_window_label' => $weekendWindowLabel,
        ];
    }

    /**
     * Gecədən keçən yetim çıxışları (saat 07:00-dan əvvəlki check_out, həmin gün girişi olmayan)
     * əvvəlki günün girişinə bağlayaraq tarix üzrə qruplaşdırır.
     */
    protected function groupLogsByLogicalDate($rawLogs, string $monthStartStr, string $monthEndStr)
    {
        $grouped = [];

        foreach ($rawLogs as $log) {
            $logDate = $log->date ? $log->date->toDateString() : $log->scanned_at->toDateString();
            $grouped[$logDate][] = $log;
        }

        // 07:00-dan əvvəlki yetim check_out-ları əvvəlki günə daşı (əvvəlki gündə check_in varsa)
        foreach (array_keys($grouped) as $dateStr) {
            $dayLogs = collect($grouped[$dateStr]);
            $prevDateStr = Carbon::parse($dateStr)->subDay()->toDateString();

            if (!isset($grouped[$prevDateStr])) {
                continue;
            }

            $prevLogs = collect($grouped[$prevDateStr]);
            $prevHasCheckIn = $prevLogs->contains('type', 'check_in');
            $prevHasCheckOut = $prevLogs->contains('type', 'check_out');

            if (!$prevHasCheckIn || $prevHasCheckOut) {
                continue;
            }

            $firstCheckInToday = $dayLogs->where('type', 'check_in')->sortBy('scanned_at')->first();
            $remaining = [];

            foreach ($dayLogs as $log) {
                $isEarlyOrphanCheckout = $log->type === 'check_out'
                    && $log->scanned_at->hour < 7
                    && (!$firstCheckInToday || $log->scanned_at->lt($firstCheckInToday->scanned_at));

                if ($isEarlyOrphanCheckout) {
                    $grouped[$prevDateStr][] = $log;
                } else {
                    $remaining[] = $log;
                }
            }

            $grouped[$dateStr] = $remaining;
        }

        $result = collect();
        foreach ($grouped as $dateStr => $items) {
            if ($dateStr < $monthStartStr || $dateStr > $monthEndStr || empty($items)) {
                continue;
            }
            $result->put($dateStr, collect($items));
        }

        return $result;
    }

    /**
     * Başlama və bitmə saatlarından Carbon pəncərəsi qurur (gecədən keçən smenləri dəstəkləyir).
     */
    protected function buildWindowCarbons(Carbon $day, string $startTime, string $endTime): array
    {
        $startStr = substr(trim($startTime), 0, 5);
        $endStr = substr(trim($endTime), 0, 5);

        $start = Carbon::parse($day->toDateString() . ' ' . $startStr);
        $end = Carbon::parse($day->toDateString() . ' ' . $endStr);

        if ($end->lte($start)) {
            $end->addDay();
        }

        return [$start, $end];
    }

    public static function formatMinutes(int $minutes): string
    {
        $minutes = max(0, $minutes);
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        if ($hours === 0) {
            return "{$mins} dəq";
        }
        if ($mins === 0) {
            return "{$hours} saat";
        }

        return "{$hours} s {$mins} d";
    }

    protected function azMonthName(int $month): string
    {
        return match ($month) {
            1 => 'Yanvar',
            2 => 'Fevral',
            3 => 'Mart',
            4 => 'Aprel',
            5 => 'May',
            6 => 'İyun',
            7 => 'İyul',
            8 => 'Avqust',
            9 => 'Sentyabr',
            10 => 'Oktyabr',
            11 => 'Noyabr',
            12 => 'Dekabr',
            default => (string) $month,
        };
    }

    protected function azShortWeekday(int $isoDay): string
    {
        return match ($isoDay) {
            1 => 'B.e',
            2 => 'Ç.a',
            3 => 'Çər',
            4 => 'C.a',
            5 => 'Cüm',
            6 => 'Şən',
            7 => 'Baz',
            default => '',
        };
    }
}
