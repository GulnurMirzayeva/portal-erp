<?php

namespace App\Services;

use App\Models\AttendanceBranch;
use App\Models\AttendanceLog;
use App\Models\AttendanceSetting;
use App\Models\AttendanceWorker;
use App\Models\EmployeeSchedule;
use App\Models\WorkerTimeType;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AttendanceService
{
    /**
     * İki GPS nöqtəsi arasındakı məsafəni Haversine düsturu ilə (metrlə) hesablayır.
     */
    public function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // metr

        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return round($angle * $earthRadius, 2);
    }

    /**
     * İşçinin QR skan və giriş-çıxış sorğusunu emal edir və bütün təhlükəsizlik qaydalarını yoxlayır.
     */
    public function processAttendance(
        string $branchToken,
        int $workerId,
        ?string $pinCode,
        ?float $userLat,
        ?float $userLng,
        ?string $deviceUuid,
        ?string $deviceModel,
        ?string $ipAddress,
        ?string $userAgent,
        ?string $forceType = null,
        ?int $workerTimeTypeId = null,
        ?string $reason = null
    ): array {
        $now = Carbon::now();
        $today = $now->toDateString();
        $cleanReason = $reason !== null ? trim($reason) : null;
        if ($cleanReason === '') {
            $cleanReason = null;
        }

        // 1. Filialı yoxlayırıq
        $branch = AttendanceBranch::where('qr_token', $branchToken)->first();
        if (!$branch || !$branch->is_active) {
            return [
                'success' => false,
                'message' => 'Filial aktiv deyil və ya QR kod etibarsızdır.',
                'reason' => 'invalid_branch',
            ];
        }

        // 2. İşçini yoxlayırıq
        $worker = AttendanceWorker::find($workerId);
        if (!$worker || !$worker->is_active) {
            $this->logAttempt([
                'worker_id' => $workerId,
                'worker_name' => $worker ? $worker->name : 'Naməlum İşçi',
                'branch_id' => $branch->id,
                'branch_name' => $branch->name,
                'date' => $today,
                'type' => 'unknown',
                'scanned_at' => $now,
                'latitude' => $userLat,
                'longitude' => $userLng,
                'distance_meters' => null,
                'device_uuid' => $deviceUuid,
                'device_model' => $deviceModel,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'status' => 'rejected',
                'rejection_reason' => 'inactive_worker',
                'rejection_details' => 'Deaktiv və ya mövcud olmayan işçi cəhdi.',
                'is_violation' => true,
            ]);

            return [
                'success' => false,
                'message' => 'İşçi tapılmadı və ya statusu deaktivdir.',
                'reason' => 'inactive_worker',
            ];
        }

        // ERP Employee profili və vəzifə əsaslı dinamik qaydalar
        $employee = $worker->resolveEmployee();
        $isCurator = $employee ? $employee->isCurator() : false;
        $selectShiftOnQr = $employee ? $employee->shouldSelectShiftOnQr() : false;
        $requireLateExp = $employee ? $employee->requiresLateExplanation() : false;
        $requireEarlyReq = $employee ? $employee->requiresEarlyLeaveRequest() : false;

        // İşçinin real cari statusunu təyin edirik (check_in | check_out | break_out | break_in)
        $currentCheckIn = $worker->currentCheckInLog();
        $isOnBreak = $worker->isOnBreak();

        // 2.1. Filial uyğunluğu yoxlanışı (Kuratorlar gün ərzində bir neçə filialda giriş edə bilər!)
        if ($currentCheckIn && (int) $currentCheckIn->branch_id !== (int) $branch->id) {
            if ($isCurator && !$isOnBreak) {
                $currentCheckIn = null;
            } else {
                $checkedInBranchName = $currentCheckIn->branch_name ?: 'digər filial';
                $details = "İşçi '{$worker->name}' hal-hazırda '{$checkedInBranchName}' filialında aktiv işdədir (Giriş: {$currentCheckIn->scanned_at}). '{$branch->name}' filialından çıxış və ya yeni giriş cəhdi bloklandı.";

                $this->logAttempt([
                    'worker_id' => $worker->id,
                    'worker_name' => $worker->name,
                    'branch_id' => $branch->id,
                    'branch_name' => $branch->name,
                    'date' => $today,
                    'type' => $forceType ?: 'check_out',
                    'scanned_at' => $now,
                    'latitude' => $userLat,
                    'longitude' => $userLng,
                    'distance_meters' => null,
                    'device_uuid' => $deviceUuid,
                    'device_model' => $deviceModel,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'status' => 'rejected',
                    'rejection_reason' => 'branch_mismatch',
                    'rejection_details' => $details,
                    'is_violation' => true,
                ]);

                return [
                    'success' => false,
                    'message' => "Siz hal-hazırda \"{$checkedInBranchName}\" filialında işə giriş etmisiniz! İşdən çıxışı yalnız giriş etdiyiniz filialda (\"{$checkedInBranchName}\") qeydə ala bilərsiniz.",
                    'reason' => 'branch_mismatch',
                    'checked_in_branch_id' => $currentCheckIn->branch_id,
                    'checked_in_branch_name' => $checkedInBranchName,
                ];
            }
        }

        $expectedAction = $isOnBreak ? 'break_in' : ($currentCheckIn ? 'check_out' : 'check_in');
        $actionType = $forceType ?: $expectedAction;

        // 2.2. Qısa ayrılma (break_out / break_in) və köhnə tab yoxlanışı
        $isValidBreakOut = ($actionType === 'break_out' && $currentCheckIn && !$isOnBreak);
        if ($forceType && $forceType !== $expectedAction && !$isValidBreakOut) {
            $reasonCode = $expectedAction === 'check_out' ? 'already_checked_in' : ($expectedAction === 'break_in' ? 'on_break' : 'already_checked_out');
            $message = match ($expectedAction) {
                'check_out' => 'Siz artıq işə giriş etmisiniz! Səhifə cari vəziyyətə uyğun yeniləndi.',
                'break_in' => 'Siz hazırda qısa müddətlik ayrılmadasınız. Əvvəlcə filiala qayıdışı təsdiqləyin.',
                default => 'Siz artıq işdən çıxış etmisiniz! Yenidən giriş etmək üçün düyməni sıxa bilərsiniz.',
            };

            return [
                'success' => false,
                'message' => $message,
                'reason' => $reasonCode,
                'next_action' => $expectedAction,
                'active_checkin_branch_id' => $currentCheckIn?->branch_id,
                'active_checkin_branch_name' => $currentCheckIn?->branch_name,
            ];
        }

        if ($actionType === 'break_out' && !$cleanReason) {
            return [
                'success' => false,
                'message' => 'Zəhmət olmasa filialdan qısa müddətlik ayrılma səbəbini qeyd edin.',
                'reason' => 'break_reason_required',
            ];
        }

        // 3. PIN Kod yoxlanışı (Əgər sistemdə aktivdirsə)
        $isPinRequired = AttendanceSetting::isPinRequired();
        if ($isPinRequired) {
            $cleanEnteredPin = trim((string) $pinCode);
            $cleanWorkerPin = trim((string) $worker->pin_code);

            if (empty($cleanEnteredPin)) {
                $this->logAttempt([
                    'worker_id' => $worker->id,
                    'worker_name' => $worker->name,
                    'branch_id' => $branch->id,
                    'branch_name' => $branch->name,
                    'date' => $today,
                    'type' => $actionType,
                    'scanned_at' => $now,
                    'latitude' => $userLat,
                    'longitude' => $userLng,
                    'distance_meters' => null,
                    'device_uuid' => $deviceUuid,
                    'device_model' => $deviceModel,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'status' => 'rejected',
                    'rejection_reason' => 'pin_required',
                    'rejection_details' => 'PIN kod daxil edilməyib.',
                    'is_violation' => false,
                ]);

                return [
                    'success' => false,
                    'message' => 'Zəhmət olmasa 4 rəqəmli PIN kodunuzu daxil edin.',
                    'reason' => 'pin_required',
                ];
            }

            if (!empty($cleanWorkerPin) && $cleanEnteredPin !== $cleanWorkerPin) {
                $this->logAttempt([
                    'worker_id' => $worker->id,
                    'worker_name' => $worker->name,
                    'branch_id' => $branch->id,
                    'branch_name' => $branch->name,
                    'date' => $today,
                    'type' => $actionType,
                    'scanned_at' => $now,
                    'latitude' => $userLat,
                    'longitude' => $userLng,
                    'distance_meters' => null,
                    'device_uuid' => $deviceUuid,
                    'device_model' => $deviceModel,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'status' => 'rejected',
                    'rejection_reason' => 'wrong_pin',
                    'rejection_details' => "Daxil edilən PIN kod yanlışdır: {$cleanEnteredPin}",
                    'is_violation' => true,
                ]);

                return [
                    'success' => false,
                    'message' => 'Daxil etdiyiniz PIN kod yanlışdır!',
                    'reason' => 'wrong_pin',
                ];
            }
        }

        // 4. GPS və Məsafə Yoxlanışı (Geofencing)
        if ($userLat === null || $userLng === null) {
            $this->logAttempt([
                'worker_id' => $worker->id,
                'worker_name' => $worker->name,
                'branch_id' => $branch->id,
                'branch_name' => $branch->name,
                'date' => $today,
                'type' => $actionType,
                'scanned_at' => $now,
                'latitude' => null,
                'longitude' => null,
                'distance_meters' => null,
                'device_uuid' => $deviceUuid,
                'device_model' => $deviceModel,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'status' => 'rejected',
                'rejection_reason' => 'location_permission_denied',
                'rejection_details' => 'Brauzer GPS məkan icazəsi vermədi və ya koordinatlar tapılmadı.',
                'is_violation' => true,
            ]);

            return [
                'success' => false,
                'message' => 'GPS məkan məlumatı alınmadı. Zəhmət olmasa telefonunuzda və brauzerdə məkan (lokasiya) icazəsini aktiv edin.',
                'reason' => 'location_permission_denied',
            ];
        }

        $distance = null;
        if ($branch->latitude && $branch->longitude) {
            $distance = $this->calculateDistance($userLat, $userLng, (float) $branch->latitude, (float) $branch->longitude);
            // Qlobal tənzimləmələrdən bütün filiallar üçün vahid radius götürülür
            $maxAllowedRadius = (int) AttendanceSetting::get('default_radius_meters', 100);

            if ($distance > $maxAllowedRadius) {
                $diff = round($distance - $maxAllowedRadius);
                $details = "İşçi filial mərkəzindən {$distance} metr məsafədədir. İcazə verilən maksimal radius: {$maxAllowedRadius} metr. ({$diff} metr artıqdır).";

                $this->logAttempt([
                    'worker_id' => $worker->id,
                    'worker_name' => $worker->name,
                    'branch_id' => $branch->id,
                    'branch_name' => $branch->name,
                    'date' => $today,
                    'type' => $actionType,
                    'scanned_at' => $now,
                    'latitude' => $userLat,
                    'longitude' => $userLng,
                    'distance_meters' => $distance,
                    'device_uuid' => $deviceUuid,
                    'device_model' => $deviceModel,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'status' => 'rejected',
                    'rejection_reason' => 'out_of_range',
                    'rejection_details' => $details,
                    'is_violation' => true,
                ]);

                return [
                    'success' => false,
                    'message' => "Siz filial ərazisində deyilsiniz! Filialdan məsafəniz: {$distance} metr (İcazə verilən: {$maxAllowedRadius} m).",
                    'reason' => 'out_of_range',
                    'distance' => $distance,
                    'max_radius' => $maxAllowedRadius,
                ];
            }
        }

        // 5. Cihaz Limiti və Təhkimat Yoxlanışı (1 Telefonda yalnız 1 işçi)
        if (AttendanceSetting::isSingleDeviceEnforced() && !empty($deviceUuid)) {
            // A) Bu cihaz artıq bazada başqa aktiv işçiyə təhkim olunubmu?
            $boundToOtherWorker = AttendanceWorker::where('registered_device_uuid', $deviceUuid)
                ->where('id', '!=', $worker->id)
                ->where('is_active', true)
                ->first();

            if ($boundToOtherWorker) {
                $details = "Bu cihaz artıq '{$boundToOtherWorker->name}' (ID: {$boundToOtherWorker->id}) üçün təhkim olunub. '{$worker->name}' bu telefonla qeydiyyat edə bilməz.";

                $this->logAttempt([
                    'worker_id' => $worker->id,
                    'worker_name' => $worker->name,
                    'branch_id' => $branch->id,
                    'branch_name' => $branch->name,
                    'date' => $today,
                    'type' => $actionType,
                    'scanned_at' => $now,
                    'latitude' => $userLat,
                    'longitude' => $userLng,
                    'distance_meters' => $distance,
                    'device_uuid' => $deviceUuid,
                    'device_model' => $deviceModel,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'status' => 'rejected',
                    'rejection_reason' => 'device_bound_to_other',
                    'rejection_details' => $details,
                    'is_violation' => true,
                ]);

                return [
                    'success' => false,
                    'message' => "Bu telefon artıq başqa işçiyə ({$boundToOtherWorker->name}) təhkim edilib! Hər kəs yalnız öz şəxsi telefonundan istifadə etməlidir.",
                    'reason' => 'device_bound_to_other',
                ];
            }

            // B) Bu gün bu cihazdan başqa işçi tərəfindən qeydiyyat aparılıbmı?
            $otherWorkerLog = AttendanceLog::where('date', $today)
                ->where('device_uuid', $deviceUuid)
                ->where('worker_id', '!=', $worker->id)
                ->where('status', 'success')
                ->latest('scanned_at')
                ->first();

            if ($otherWorkerLog) {
                $details = "Bu cihazdan bu gün artıq '{$otherWorkerLog->worker_name}' (ID: {$otherWorkerLog->worker_id}) üçün qeydiyyat aparılıb. '{$worker->name}' bu telefonla vura bilməz.";

                $this->logAttempt([
                    'worker_id' => $worker->id,
                    'worker_name' => $worker->name,
                    'branch_id' => $branch->id,
                    'branch_name' => $branch->name,
                    'date' => $today,
                    'type' => $actionType,
                    'scanned_at' => $now,
                    'latitude' => $userLat,
                    'longitude' => $userLng,
                    'distance_meters' => $distance,
                    'device_uuid' => $deviceUuid,
                    'device_model' => $deviceModel,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'status' => 'rejected',
                    'rejection_reason' => 'device_already_used',
                    'rejection_details' => $details,
                    'is_violation' => true,
                ]);

                return [
                    'success' => false,
                    'message' => "Bu telefondan bu gün artıq başqa işçi ({$otherWorkerLog->worker_name}) üçün giriş-çıxış qeydə alınıb! Hər kəs yalnız öz telefonundan istifadə etməlidir.",
                    'reason' => 'device_already_used',
                ];
            }
        }

        // 5.5. Smen, gecikmə, tez çıxma və fasilə hesablanması
        $timeTypeService = app(WorkerTimeTypeService::class);
        $isHoliday = $timeTypeService->isHoliday($now);
        $selectedShift = null;
        $lateMinutes = null;
        $earlyLeaveMinutes = null;
        $overtimeMinutes = null;
        $breakMinutes = null;
        $hrReviewStatus = null;

        if ($actionType === 'check_in') {
            $branchTimedShifts = $timeTypeService->getEffectiveTypesForBranch($branch->id, true);
            $alreadyCheckedInToday = AttendanceLog::where('worker_id', $worker->id)
                ->whereDate('date', $today)
                ->where('type', 'check_in')
                ->where('status', 'success')
                ->exists();

            if ($selectShiftOnQr && $branchTimedShifts->isNotEmpty()) {
                if ($workerTimeTypeId) {
                    $selectedShift = WorkerTimeType::find($workerTimeTypeId);
                } elseif ($isCurator && $alreadyCheckedInToday) {
                    $firstShiftId = AttendanceLog::where('worker_id', $worker->id)
                        ->whereDate('date', $today)
                        ->where('type', 'check_in')
                        ->where('status', 'success')
                        ->whereNotNull('worker_time_type_id')
                        ->value('worker_time_type_id');
                    $selectedShift = $firstShiftId ? WorkerTimeType::find($firstShiftId) : null;
                }

                if (!$selectedShift) {
                    return [
                        'success' => false,
                        'message' => 'Zəhmət olmasa iş smeninizi seçin.',
                        'reason' => 'shift_required',
                    ];
                }
            } elseif ($workerTimeTypeId) {
                $selectedShift = WorkerTimeType::find($workerTimeTypeId);
            }

            $scheduledStart = null;
            $graceMinutes = (int) AttendanceSetting::get('late_tolerance_minutes', '15');

            if ($selectedShift && $selectedShift->has_time) {
                $sched = $selectedShift->resolveScheduleForDate($now, $isHoliday);
                $scheduledStart = $sched['start_time'] ?? null;
                $graceMinutes = $selectedShift->grace_period_minutes ?? $graceMinutes;
            } elseif ($employee && !$selectShiftOnQr && ($empWindow = $employee->resolveWorkTimesForDate($now))) {
                $scheduledStart = $empWindow['start_time'];
                $graceMinutes = $employee->grace_period_minutes ?? $graceMinutes;
            } elseif ($employee && !$selectShiftOnQr && !empty($employee->work_start_time)) {
                $scheduledStart = $employee->work_start_time;
                $graceMinutes = $employee->grace_period_minutes ?? $graceMinutes;
            } elseif (AttendanceSetting::get('track_late_arrivals', '0') === '1') {
                $scheduledStart = $branch->getTodayWorkStartTime() ?: AttendanceSetting::get('work_start_time', '09:00');
            }

            // Kurator gün ərzində artıq giriş edibsə, sonrakı filiallarda gecikmə sayılmır
            $shouldCheckLate = !($isCurator && $alreadyCheckedInToday);
            if ($shouldCheckLate && $scheduledStart) {
                $startCarbon = Carbon::parse($today . ' ' . $scheduledStart);
                $threshold = (clone $startCarbon)->addMinutes($graceMinutes);

                if ($now->greaterThan($threshold)) {
                    $lateMinutes = (int) abs($now->diffInMinutes($startCarbon));
                }
            }

            if ($lateMinutes !== null && $lateMinutes > 0) {
                if ($requireLateExp && !$cleanReason) {
                    return [
                        'success' => false,
                        'message' => "Siz işə {$lateMinutes} dəqiqə gecikmisiniz (Başlama: {$scheduledStart}, bağışlama: {$graceMinutes} dəq). Girişi təsdiqləmək üçün izahat yazın.",
                        'reason' => 'late_explanation_required',
                        'late_minutes' => $lateMinutes,
                        'scheduled_start' => $scheduledStart,
                        'grace_minutes' => $graceMinutes,
                    ];
                }
                $hrReviewStatus = 'pending';
            }
        } elseif ($actionType === 'check_out') {
            $selectedShift = $currentCheckIn?->timeType;
            if (!$selectedShift && $employee) {
                $todaySched = EmployeeSchedule::with('timeType')
                    ->where('employee_id', $employee->id)
                    ->whereDate('date', $today)
                    ->first();
                $selectedShift = $todaySched?->timeType;
            }

            $scheduledStart = null;
            $scheduledEnd = null;
            $baseDateStr = $currentCheckIn && $currentCheckIn->date ? $currentCheckIn->date->toDateString() : $today;

            if ($selectedShift && $selectedShift->has_time) {
                $sched = $selectedShift->resolveScheduleForDate(Carbon::parse($baseDateStr), $isHoliday);
                $scheduledStart = $sched['start_time'] ?? null;
                $scheduledEnd = $sched['end_time'] ?? null;
            } elseif ($employee && !$selectShiftOnQr && ($empWindow = $employee->resolveWorkTimesForDate(Carbon::parse($baseDateStr)))) {
                $scheduledStart = $empWindow['start_time'];
                $scheduledEnd = $empWindow['end_time'];
            } elseif ($employee && !$selectShiftOnQr && !empty($employee->work_end_time)) {
                $scheduledStart = $employee->work_start_time;
                $scheduledEnd = $employee->work_end_time;
            }

            if ($scheduledEnd) {
                $endCarbon = Carbon::parse($baseDateStr . ' ' . $scheduledEnd);
                if ($scheduledStart && $scheduledEnd <= $scheduledStart) {
                    $endCarbon->addDay();
                }

                if ($now->lessThan($endCarbon)) {
                    $earlyLeaveMinutes = (int) abs($endCarbon->diffInMinutes($now));
                } elseif ($now->greaterThan($endCarbon)) {
                    $overtimeMinutes = (int) abs($now->diffInMinutes($endCarbon));
                }
            }

            if ($earlyLeaveMinutes !== null && $earlyLeaveMinutes > 0) {
                if ($requireEarlyReq && !$cleanReason) {
                    return [
                        'success' => false,
                        'message' => "Smeniniz saat {$scheduledEnd}-də bitir ({$earlyLeaveMinutes} dəqiqə tez çıxırsınız). Çıxışı təsdiqləmək üçün icazə ərizəsini yazın.",
                        'reason' => 'early_leave_reason_required',
                        'early_leave_minutes' => $earlyLeaveMinutes,
                        'scheduled_end' => $scheduledEnd,
                    ];
                }
                if ($cleanReason || $requireEarlyReq) {
                    $hrReviewStatus = 'pending';
                }
            }
        } elseif ($actionType === 'break_in') {
            $lastBreakOut = $worker->lastSuccessLog();
            if ($lastBreakOut && $lastBreakOut->type === 'break_out' && $lastBreakOut->scanned_at) {
                $breakMinutes = (int) abs($now->diffInMinutes($lastBreakOut->scanned_at));
            }
            $selectedShift = $currentCheckIn?->timeType;
        } elseif ($actionType === 'break_out') {
            $selectedShift = $currentCheckIn?->timeType;
        }

        // 6. UĞURLU QEYDİYYAT!
        // Gecəyarısını keçən çıxış / fasilə (məs: 5-i girib 6-sı 02:01-də çıxırsa, 07:00-a qədər) giriş gününün tarixinə yazılır
        $logDate = $today;
        if (
            in_array($actionType, ['check_out', 'break_out', 'break_in'], true)
            && $currentCheckIn
            && $currentCheckIn->date
            && $currentCheckIn->scanned_at
            && $currentCheckIn->scanned_at->diffInMinutes($now) <= AttendanceWorker::MAX_SESSION_HOURS * 60
            && ($currentCheckIn->date->toDateString() === $today || $now->hour < AttendanceWorker::OVERNIGHT_CUTOFF_HOUR)
        ) {
            $logDate = $currentCheckIn->date->toDateString();
        }

        $log = AttendanceLog::create([
            'worker_id' => $worker->id,
            'worker_name' => $worker->name,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'worker_time_type_id' => $selectedShift?->id,
            'date' => $logDate,
            'type' => $actionType,
            'scanned_at' => $now,
            'latitude' => $userLat,
            'longitude' => $userLng,
            'distance_meters' => $distance,
            'late_minutes' => $lateMinutes,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'overtime_minutes' => $overtimeMinutes,
            'break_minutes' => $breakMinutes,
            'device_uuid' => $deviceUuid,
            'device_model' => $deviceModel,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'status' => 'success',
            'rejection_reason' => null,
            'rejection_details' => null,
            'reason' => $cleanReason,
            'hr_review_status' => $hrReviewStatus,
            'is_violation' => false,
        ]);

        // Tabelə avtomatik yazılış (yalnız HR əl ilə redaktə etməyibsə)
        if ($actionType === 'check_in' && $employee) {
            $existingSchedule = EmployeeSchedule::where('employee_id', $employee->id)
                ->whereDate('date', $today)
                ->first();

            if (!$existingSchedule || !$existingSchedule->is_edited) {
                $statusCode = $selectedShift
                    ? $selectedShift->short_code
                    : ($employee->work_start_time
                        ? ($employee->work_start_time . ($employee->work_end_time ? '–' . $employee->work_end_time : ''))
                        : 'İşdə');

                $payload = [
                    'attendance_branch_id' => $branch->id,
                    'worker_time_type_id' => $selectedShift?->id,
                    'status_code' => $statusCode,
                    'source' => 'auto',
                    'is_edited' => false,
                ];

                if ($existingSchedule) {
                    $existingSchedule->update($payload);
                } else {
                    EmployeeSchedule::create(array_merge($payload, [
                        'employee_id' => $employee->id,
                        'date' => $today,
                    ]));
                }
            }
        }

        // İşçiyə cihaz bağlamasını tətbiq edirik / yeniləyirik
        if (!empty($deviceUuid) && $worker->registered_device_uuid !== $deviceUuid) {
            $worker->update(['registered_device_uuid' => $deviceUuid]);
        }

        $typeNameAz = match ($actionType) {
            'check_in' => 'İşə Giriş',
            'check_out' => 'İşdən Çıxış',
            'break_out' => 'Qısa Müddətlik Ayrılma',
            'break_in' => 'Filiala Qayıdış',
            default => 'Qeydiyyat',
        };

        return [
            'success' => true,
            'message' => "{$typeNameAz} uğurla qeydə alındı!",
            'time' => $now->format('H:i'),
            'date' => $now->format('d.m.Y'),
            'type' => $actionType,
            'type_name' => $typeNameAz,
            'worker_name' => $worker->name,
            'branch_name' => $branch->name,
            'shift_name' => $selectedShift?->name,
            'late_minutes' => $lateMinutes,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'break_minutes' => $breakMinutes,
            'distance' => $distance !== null ? "{$distance} m" : 'Təyin edilməyib',
            'next_action' => $worker->refresh()->next_action,
            'is_on_break' => $worker->isOnBreak(),
        ];
    }

    /**
     * Cəhdi bazaya qeyd edir.
     */
    protected function logAttempt(array $data): AttendanceLog
    {
        return AttendanceLog::create($data);
    }

    /**
     * PortalWebsite-dan filialları və işçiləri sinxronizasiya edir.
     */
    public function syncFromPortalWebsite(): array
    {
        $branchesCount = 0;
        $workersCount = 0;

        // İlkin tənzimləmələri təmin edirik
        AttendanceSetting::firstOrCreate(['key' => 'require_pin'], ['value' => '0', 'description' => 'PIN kod tələb olunsun (1/0)']);
        AttendanceSetting::firstOrCreate(['key' => 'default_radius_meters'], ['value' => '100', 'description' => 'Defolt filial radiusu (metr)']);
        AttendanceSetting::firstOrCreate(['key' => 'allow_device_reuse'], ['value' => '0', 'description' => 'Bir telefondan bir neçə işçiyə icazə (0=Xeyr, 1=Bəli)']);
        AttendanceSetting::firstOrCreate(['key' => 'work_start_time'], ['value' => '09:00', 'description' => 'İşin başlama saatı']);
        AttendanceSetting::firstOrCreate(['key' => 'late_tolerance_minutes'], ['value' => '15', 'description' => 'Gecikmə üçün icazə verilən dəqiqə']);
        AttendanceSetting::firstOrCreate(['key' => 'auto_checkout_enabled'], ['value' => '0', 'description' => 'Avtomatik çıxış deaktivdir (0)']);
        AttendanceSetting::firstOrCreate(['key' => 'auto_checkout_time'], ['value' => '06:00', 'description' => 'Avtomatik çıxışın icra saatı']);

        // 1. Əvvəlcə HTTP API vasitəsilə filialları çəkirik (qaimələr və mühasibatlıq kimi 100% işləyən etibarlı kanal)
        try {
            $portalService = app(\App\Services\PortalWebsiteService::class);
            $apiBranches = $portalService->getBranches();

            if (!empty($apiBranches)) {
                foreach ($apiBranches as $ab) {
                    $bId = $ab['id'] ?? null;
                    $bName = $ab['name'] ?? null;
                    if (!$bId || !$bName) continue;

                    $branch = AttendanceBranch::where('portal_branch_id', $bId)->first();
                    if (!$branch) {
                        $token = AttendanceBranch::generateUniqueToken();
                        AttendanceBranch::create([
                            'portal_branch_id' => $bId,
                            'name' => $bName,
                            'slug' => Str::slug($bName),
                            'qr_token' => $token,
                            'work_time_weekdays_start' => '14:00',
                            'work_time_weekdays_end' => '00:00',
                            'work_time_weekend_start' => '12:00',
                            'work_time_weekend_end' => '00:00',
                            'radius_meters' => (int) AttendanceSetting::get('default_radius_meters', 100),
                            'is_active' => true,
                        ]);
                        $branchesCount++;
                    } else {
                        $branch->update(['name' => $bName]);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::warning("API branches sync warning: " . $e->getMessage());
        }

        // 2. Əgər birbaşa DB bağlantısı mümkündürsə, xəritə, koordinat və işçiləri zənginləşdiririk
        $dbError = null;
        try {
            $portalBranches = DB::connection('portal_website')->table('branches')
                ->leftJoin('branch_translations', function ($join) {
                    $join->on('branches.id', '=', 'branch_translations.branch_id')
                         ->where('branch_translations.locale', '=', 'az');
                })
                ->select([
                    'branches.id',
                    'branches.slug',
                    'branches.map',
                    'branches.is_open',
                    'branches.work_time_weekdays_start',
                    'branches.work_time_weekdays_end',
                    'branches.work_time_weekend_start',
                    'branches.work_time_weekend_end',
                    DB::raw('COALESCE(branch_translations.name, branches.slug) as branch_name'),
                ])
                ->get();

            foreach ($portalBranches as $pb) {
                $lat = null;
                $lng = null;

                if (!empty($pb->map)) {
                    if (preg_match('/!3d([0-9.]+)/', $pb->map, $mLat)) {
                        $lat = (float) $mLat[1];
                    }
                    if (preg_match('/!2d([0-9.]+)/', $pb->map, $mLng)) {
                        $lng = (float) $mLng[1];
                    }
                    if (($lat === null || $lng === null) && preg_match('/[?&]q=([0-9.]+),([0-9.]+)/', $pb->map, $mQ)) {
                        $lat = (float) $mQ[1];
                        $lng = (float) $mQ[2];
                    }
                }

                $branch = AttendanceBranch::where('portal_branch_id', $pb->id)->first();

                if (!$branch) {
                    $token = AttendanceBranch::generateUniqueToken();
                    AttendanceBranch::create([
                        'portal_branch_id' => $pb->id,
                        'name' => $pb->branch_name,
                        'slug' => $pb->slug ?: Str::slug($pb->branch_name),
                        'qr_token' => $token,
                        'map_url' => $pb->map,
                        'latitude' => $lat,
                        'longitude' => $lng,
                        'work_time_weekdays_start' => $pb->work_time_weekdays_start,
                        'work_time_weekdays_end' => $pb->work_time_weekdays_end,
                        'work_time_weekend_start' => $pb->work_time_weekend_start,
                        'work_time_weekend_end' => $pb->work_time_weekend_end,
                        'radius_meters' => (int) AttendanceSetting::get('default_radius_meters', 100),
                        'is_active' => true,
                    ]);
                    $branchesCount++;
                } else {
                    $updates = [
                        'name' => $pb->branch_name,
                        'work_time_weekdays_start' => $pb->work_time_weekdays_start,
                        'work_time_weekdays_end' => $pb->work_time_weekdays_end,
                        'work_time_weekend_start' => $pb->work_time_weekend_start,
                        'work_time_weekend_end' => $pb->work_time_weekend_end,
                    ];
                    if (!empty($pb->map)) {
                        $updates['map_url'] = $pb->map;
                    }
                    if (empty($branch->latitude) && $lat) {
                        $updates['latitude'] = $lat;
                    }
                    if (empty($branch->longitude) && $lng) {
                        $updates['longitude'] = $lng;
                    }
                    $branch->update($updates);
                }
            }
        } catch (\Exception $e) {
            $dbError = $e->getMessage();
            Log::warning("PortalWebsite DB sync xətası (API məlumatları saxlanıldı): " . $dbError);
        }

        // 3. ERP-nin öz vahid işçi kartotekasından (employees) aktiv işçiləri sinxronlaşdırırıq
        // (PortalWebsite DB bağlantısından asılı olmadan həmişə icra olunur)
        $deactivatedCount = 0;
        $activeEmployees = \App\Models\Employee::where('status', 'active')->get();
        $activePortalWorkerIds = $activeEmployees
            ->map(fn ($e) => $e->portal_worker_id ?: $e->id)
            ->unique()
            ->values()
            ->all();
        $employeeService = app(\App\Services\EmployeeService::class);

        foreach ($activeEmployees as $emp) {
            $employeeService->syncToAttendanceWorker($emp);
            $workersCount++;
        }

        // 4. ERP-də aktiv olmayan (dismissed/inactive) işçiləri AttendanceWorker-də də deaktiv edirik
        if (!empty($activePortalWorkerIds)) {
            $deactivatedCount = AttendanceWorker::whereNotNull('portal_worker_id')
                ->whereNotIn('portal_worker_id', $activePortalWorkerIds)
                ->where('is_active', true)
                ->update(['is_active' => false]);
        }

        $totalBranches = AttendanceBranch::count();
        $totalWorkers = AttendanceWorker::count();
        $activeWorkers = AttendanceWorker::where('is_active', true)->count();

        if ($totalBranches > 0) {
            $message = "Sinxronizasiya tamamlandı! Baza üzrə cəmi {$totalBranches} filial və {$activeWorkers} aktiv işçi mövcuddur.";
            if ($workersCount > 0) {
                $message .= " {$workersCount} yeni işçi əlavə edildi.";
            }
            if (!empty($deactivatedCount) && $deactivatedCount > 0) {
                $message .= " {$deactivatedCount} işçi deaktiv edildi (Portal-da aktiv olmadığı üçün).";
            } elseif ($dbError) {
                $message .= " (Filiallar API vasitəsilə uğurla çəkildi).";
            }

            return [
                'success' => true,
                'message' => $message,
                'branches_synced' => $totalBranches,
                'workers_synced' => $totalWorkers,
                'active_workers' => $activeWorkers,
                'deactivated_workers' => $deactivatedCount ?? 0,
                'db_error' => $dbError,
            ];
        }

        return [
            'success' => false,
            'message' => 'Sinxronizasiya xətası: ' . ($dbError ?: 'Filiallar tapılmadı.'),
        ];
    }

    /**
     * Avtomatik çıxış deaktiv edilib — işçilər özləri çıxış etmədən sistem çıxış qeydə almır.
     */
    public function performAutoCheckout(): int
    {
        return 0;
    }
}
