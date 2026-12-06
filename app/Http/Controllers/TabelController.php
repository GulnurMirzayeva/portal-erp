<?php

namespace App\Http\Controllers;

use App\Models\AttendanceBranch;
use App\Models\AttendanceLog;
use App\Models\AttendanceWorker;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\HrDocument;
use App\Models\WorkerTimeType;
use App\Services\WorkerTimeTypeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TabelController extends Controller
{
    public function __construct(
        protected WorkerTimeTypeService $timeTypeService
    ) {}

    /**
     * Aylıq və Gündəlik Tabel görünüşü.
     */
    public function index(Request $request)
    {
        $viewMode = $request->input('view', 'monthly') === 'daily' ? 'daily' : 'monthly';
        $branches = AttendanceBranch::where('is_active', true)->orderBy('name')->get();

        $branchIdParam = $request->input('branch_id');
        if ($branchIdParam === null || $branchIdParam === '') {
            $selectedBranchId = $branches->first()?->id;
        } elseif ($branchIdParam === 'office') {
            $selectedBranchId = 'office';
        } else {
            $selectedBranchId = (int) $branchIdParam;
        }

        // Seçilmiş filial (və ya Ofis) işçiləri
        $employeesQuery = Employee::with(['workerTypes', 'branches', 'games'])
            ->where('status', 'active')
            ->orderBy('full_name');

        if ($selectedBranchId === 'office') {
            $employeesQuery->whereDoesntHave('branches');
        } elseif (is_int($selectedBranchId)) {
            $employeesQuery->whereHas('branches', function ($q) use ($selectedBranchId) {
                $q->where('attendance_branches.id', $selectedBranchId);
            });
        }

        $employees = $employeesQuery->get();
        $employeeIds = $employees->pluck('id')->all();

        // Filial üçün effektiv iş vaxtı tipləri (həm saatlı, həm saatsız)
        $timeTypes = $this->timeTypeService->getEffectiveTypesForBranch(
            is_int($selectedBranchId) ? $selectedBranchId : null,
            false
        );

        // Employee -> AttendanceWorker ID xəritəsi (QR logları bağlamaq üçün)
        $portalIds = $employees->map(fn ($e) => $e->portal_worker_id ?: $e->id)->filter()->unique()->all();
        $attWorkersByPortalId = AttendanceWorker::whereIn('portal_worker_id', $portalIds)
            ->get()
            ->keyBy('portal_worker_id');

        $attWorkerIds = $attWorkersByPortalId->pluck('id')->all();

        $month = $request->input('month', Carbon::now()->format('Y-m'));
        $date = $request->input('date', Carbon::today()->toDateString());

        $monthlyData = null;
        $dailyData = null;

        if ($viewMode === 'monthly') {
            $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $monthEnd = (clone $monthStart)->endOfMonth();
            $daysInMonth = $monthStart->daysInMonth;
            $todayStr = Carbon::today()->toDateString();

            $schedules = EmployeeSchedule::with(['timeType', 'editedBy'])
                ->whereIn('employee_id', $employeeIds)
                ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->get()
                ->keyBy(fn ($s) => $s->employee_id . '_' . $s->date->toDateString());

            // Gecikmə / fasilə işarələri üçün ay üzrə QR log xülasəsi
            $monthLogs = AttendanceLog::whereIn('worker_id', $attWorkerIds)
                ->where('status', 'success')
                ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->get()
                ->groupBy(fn ($l) => $l->worker_id . '_' . $l->date->toDateString());

            $days = [];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dayCarbon = (clone $monthStart)->day($d);
                $days[] = [
                    'date' => $dayCarbon->toDateString(),
                    'label' => $d . ' ' . $this->azMonthName($dayCarbon->month),
                    'is_weekend' => $dayCarbon->isWeekend(),
                    'is_holiday' => $this->timeTypeService->isHoliday($dayCarbon),
                    'is_past_or_today' => $dayCarbon->toDateString() <= $todayStr,
                ];
            }

            $hourlyLeaves = HrDocument::whereIn('employee_id', $employeeIds)
                ->where('type', HrDocument::TYPE_LEAVE)
                ->where('sub_type', 'hourly_leave')
                ->where('status', HrDocument::STATUS_APPROVED)
                ->whereDate('start_date', '>=', $monthStart->toDateString())
                ->whereDate('start_date', '<=', $monthEnd->toDateString())
                ->get()
                ->groupBy(fn (HrDocument $d) => $d->employee_id . '_' . $d->start_date->toDateString());

            $monthlyData = [
                'month' => $monthStart->format('Y-m'),
                'month_title' => $this->azMonthName($monthStart->month) . ' ' . $monthStart->year,
                'days' => $days,
                'schedules' => $schedules,
                'monthLogs' => $monthLogs,
                'hourlyLeaves' => $hourlyLeaves,
            ];
        } else {
            $dayCarbon = Carbon::parse($date);
            $dayStr = $dayCarbon->toDateString();
            $nextDayStr = (clone $dayCarbon)->addDay()->toDateString();
            $isPastOrToday = $dayStr <= Carbon::today()->toDateString();

            $schedules = EmployeeSchedule::with(['timeType', 'editedBy'])
                ->whereIn('employee_id', $employeeIds)
                ->whereDate('date', $dayStr)
                ->get()
                ->keyBy('employee_id');

            // Həmin günün logları + növbəti günün gecə (00:00–07:00) əvvəlki smendən qalan köhnə çıxış logları
            $dayLogsByWorker = AttendanceLog::with(['timeType', 'hrReviewer'])
                ->whereIn('worker_id', $attWorkerIds)
                ->whereDate('date', $dayStr)
                ->where('status', 'success')
                ->orderBy('scanned_at')
                ->get()
                ->groupBy('worker_id');

            $nextMorningCheckOuts = AttendanceLog::with(['timeType', 'hrReviewer'])
                ->whereIn('worker_id', $attWorkerIds)
                ->whereDate('date', $nextDayStr)
                ->where('type', 'check_out')
                ->where('status', 'success')
                ->orderBy('scanned_at')
                ->get()
                ->filter(fn ($l) => $l->scanned_at && (int) $l->scanned_at->format('H') < 7)
                ->groupBy('worker_id');

            $dayHourlyLeavesByEmp = HrDocument::whereIn('employee_id', $employeeIds)
                ->where('type', HrDocument::TYPE_LEAVE)
                ->where('sub_type', 'hourly_leave')
                ->where('status', HrDocument::STATUS_APPROVED)
                ->whereDate('start_date', $dayStr)
                ->get()
                ->groupBy('employee_id');

            $rows = [];
            foreach ($employees as $emp) {
                $pId = $emp->portal_worker_id ?: $emp->id;
                $attWorker = $attWorkersByPortalId->get($pId);
                $rawLogs = $attWorker ? $dayLogsByWorker->get($attWorker->id, collect()) : collect();
                $isCurator = $emp->isCurator();

                $firstCheckIn = $rawLogs->where('type', 'check_in')->first();

                // Köhnə bazada gecə 00:00–07:00 arası qeyd olunmuş və bu günün girişindən əvvəlki "yetim" çıxışları bu gündən kənarlaşdırırıq
                $logs = $rawLogs->reject(function ($l) use ($firstCheckIn, $dayStr) {
                    if ($l->type !== 'check_out' || !$l->scanned_at) {
                        return false;
                    }
                    $isEarlyMorning = $l->scanned_at->toDateString() === $dayStr && (int) $l->scanned_at->format('H') < 7;
                    if (!$isEarlyMorning) {
                        return false;
                    }
                    return !$firstCheckIn || $l->scanned_at->lt($firstCheckIn->scanned_at);
                })->values();

                // Yalnız bu günün girişindən sonra və etibarlı smen müddətində (<= 18 saat, növbəti gün < 07:00) olan çıxışları saxlayırıq
                $checkOuts = $logs->where('type', 'check_out')->filter(function ($l) use ($firstCheckIn, $dayStr, $nextDayStr) {
                    if (!$l->scanned_at) {
                        return false;
                    }
                    if (!$firstCheckIn || !$firstCheckIn->scanned_at) {
                        return true;
                    }
                    if (!$l->scanned_at->gt($firstCheckIn->scanned_at)) {
                        return false;
                    }
                    if ($firstCheckIn->scanned_at->diffInMinutes($l->scanned_at) > AttendanceWorker::MAX_SESSION_HOURS * 60) {
                        return false;
                    }
                    $outDate = $l->scanned_at->toDateString();
                    if ($outDate > $dayStr) {
                        return $outDate === $nextDayStr && $l->scanned_at->hour < AttendanceWorker::OVERNIGHT_CUTOFF_HOUR;
                    }
                    return true;
                })->values();
                if ($firstCheckIn && $checkOuts->isEmpty() && $attWorker) {
                    $overnightOut = $nextMorningCheckOuts->get($attWorker->id, collect())->first();
                    if (
                        $overnightOut
                        && $overnightOut->scanned_at
                        && $firstCheckIn->scanned_at
                        && $firstCheckIn->scanned_at->diffInMinutes($overnightOut->scanned_at) <= AttendanceWorker::MAX_SESSION_HOURS * 60
                    ) {
                        $logs->push($overnightOut);
                        $checkOuts = collect([$overnightOut]);
                    }
                }

                $breakOuts = $logs->where('type', 'break_out')->values();
                $breakIns = $logs->where('type', 'break_in')->values();

                // Kuratorlar üçün günün İLK girişi və SON çıxışı (bütün filiallar üzrə)
                $lastCheckOut = $checkOuts->last();

                $visitedBranches = $logs->pluck('branch_name')->filter()->unique()->values()->all();

                $breaks = [];
                foreach ($breakOuts as $idx => $bo) {
                    $bi = $breakIns->get($idx);
                    $breaks[] = [
                        'out_time' => $bo->scanned_at ? $bo->scanned_at->format('H:i') : '—',
                        'in_time' => $bi && $bi->scanned_at ? $bi->scanned_at->format('H:i') : 'Qayıtmayıb',
                        'reason' => $bo->reason ?: '—',
                        'minutes' => $bi?->break_minutes,
                    ];
                }

                $reviewLogs = $logs->filter(fn ($l) => ($l->late_minutes > 0 || $l->early_leave_minutes > 0 || !empty($l->reason)) && in_array($l->type, ['check_in', 'check_out'], true))->values();

                $rows[] = [
                    'employee' => $emp,
                    'is_curator' => $isCurator,
                    'schedule' => $schedules->get($emp->id),
                    'first_check_in' => $firstCheckIn,
                    'last_check_out' => $lastCheckOut,
                    'is_overnight_checkout' => $lastCheckOut && $lastCheckOut->scanned_at && $lastCheckOut->scanned_at->toDateString() !== $dayStr,
                    'visited_branches' => $visitedBranches,
                    'breaks' => $breaks,
                    'hourly_leaves' => $dayHourlyLeavesByEmp->get($emp->id, collect()),
                    'review_logs' => $reviewLogs,
                ];
            }

            $dailyData = [
                'date' => $dayStr,
                'formatted_date' => $dayCarbon->format('d.m.Y'),
                'is_weekend' => $dayCarbon->isWeekend(),
                'is_holiday' => $this->timeTypeService->isHoliday($dayCarbon),
                'is_past_or_today' => $isPastOrToday,
                'rows' => $rows,
            ];
        }

        return view('tabel.index', compact(
            'viewMode',
            'branches',
            'selectedBranchId',
            'employees',
            'timeTypes',
            'attWorkersByPortalId',
            'month',
            'date',
            'monthlyData',
            'dailyData'
        ));
    }

    /**
     * HR / Admin tərəfindən tabel xanasının redaktəsi (avtomatik is_edited = true qeydi ilə).
     */
    public function saveCell(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'attendance_branch_id' => 'nullable|integer|exists:attendance_branches,id',
            'date' => 'required|date',
            'worker_time_type_id' => 'nullable|integer|exists:worker_time_types,id',
            'status_code' => 'nullable|string|max:30',
            'note' => 'nullable|string|max:255',
        ]);

        $timeType = !empty($validated['worker_time_type_id'])
            ? WorkerTimeType::find($validated['worker_time_type_id'])
            : null;

        $statusCode = $timeType
            ? $timeType->short_code
            : (trim((string) ($validated['status_code'] ?? '')) ?: 'Off');

        $dateStr = Carbon::parse($validated['date'])->toDateString();
        $schedule = EmployeeSchedule::where('employee_id', (int) $validated['employee_id'])
            ->whereDate('date', $dateStr)
            ->first();

        $attrs = [
            'attendance_branch_id' => $validated['attendance_branch_id'] ?? null,
            'worker_time_type_id' => $timeType?->id,
            'status_code' => $statusCode,
            'source' => 'manual',
            'is_edited' => true,
            'edited_by_user_id' => auth()->id(),
            'edited_at' => Carbon::now(),
            'note' => $validated['note'] ?? null,
        ];

        if ($schedule) {
            $schedule->update($attrs);
        } else {
            $schedule = EmployeeSchedule::create(array_merge($attrs, [
                'employee_id' => (int) $validated['employee_id'],
                'date' => $dateStr,
            ]));
        }

        $schedule->load(['timeType', 'editedBy']);

        return response()->json([
            'success' => true,
            'display_label' => $schedule->display_label,
            'short_code' => $schedule->timeType?->short_code ?: $schedule->status_code,
            'badge_color' => $schedule->timeType?->badge_color ?: '#64748b',
            'is_edited' => true,
            'edited_tooltip' => 'Redaktə: ' . ($schedule->editedBy?->name ?: 'HR') . ' · ' . $schedule->edited_at->format('d.m H:i'),
        ]);
    }

    /**
     * HR tərəfindən gecikmə izahatı və ya tez çıxma ərizəsinin təsdiqi (Üzrlü / Üzrsüz).
     */
    public function reviewLog(Request $request, AttendanceLog $log): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:excused,unexcused',
            'note' => 'nullable|string|max:255',
        ]);

        $log->update([
            'hr_review_status' => $validated['status'],
            'hr_reviewed_by_user_id' => auth()->id(),
            'hr_reviewed_at' => Carbon::now(),
            'hr_review_note' => $validated['note'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'status' => $log->hr_review_status,
            'label' => $log->hr_review_status === 'excused' ? 'Üzrlü' : 'Üzrsüz',
        ]);
    }

    private function azMonthName(int $month): string
    {
        return match ($month) {
            1 => 'yanvar',
            2 => 'fevral',
            3 => 'mart',
            4 => 'aprel',
            5 => 'may',
            6 => 'iyun',
            7 => 'iyul',
            8 => 'avqust',
            9 => 'sentyabr',
            10 => 'oktyabr',
            11 => 'noyabr',
            12 => 'dekabr',
            default => '',
        };
    }
}
