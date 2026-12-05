<?php

namespace App\Http\Controllers;

use App\Models\AttendanceBranch;
use App\Models\AttendanceLog;
use App\Models\AttendanceSetting;
use App\Models\AttendanceWorker;
use App\Models\Employee;
use App\Services\AttendanceService;
use App\Services\WorkerTimeTypeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AttendanceScanController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService,
        protected WorkerTimeTypeService $timeTypeService
    ) {}

    /**
     * İşçi üçün skan ekranına lazım olan dinamik policy + status datasını hazırlayır.
     */
    private function buildWorkerPayload(AttendanceWorker $w, AttendanceBranch $currentBranch, bool $isHoliday, ?Employee $employee = null): array
    {
        $employee = $employee ?: $w->resolveEmployee();
        $isCurator = $employee ? $employee->isCurator() : false;
        $checkInLog = $w->currentCheckInLog();
        $isOnBreak = $w->isOnBreak();

        // Kurator başqa filialda giriş edibsə, bu filialda bloklanmır — yeni giriş edə bilir
        $effectiveCheckIn = ($isCurator && !$isOnBreak && $checkInLog && (int) $checkInLog->branch_id !== (int) $currentBranch->id)
            ? null
            : $checkInLog;

        $nextAction = $isOnBreak ? 'break_in' : ($effectiveCheckIn ? 'check_out' : 'check_in');
        $today = Carbon::today()->toDateString();
        $alreadyCheckedInToday = $isCurator
            ? AttendanceLog::where('worker_id', $w->id)
                ->whereDate('date', $today)
                ->where('type', 'check_in')
                ->where('status', 'success')
                ->exists()
            : false;

        $activeShift = $effectiveCheckIn?->timeType;
        $activeSchedule = $activeShift ? $activeShift->resolveScheduleForDate(Carbon::now(), $isHoliday) : null;

        $todayEmpWindow = $employee?->resolveWorkTimesForDate(Carbon::now());

        return [
            'id' => $w->id,
            'name' => $w->name,
            'phone' => $w->phone ?: '',
            'branch_id' => $w->attendance_branch_id,
            'branch_name' => $w->branch?->name ?: 'Ümumi',
            'next_action' => $nextAction,
            'is_on_break' => $isOnBreak,
            'is_curator' => $isCurator,
            'already_checked_in_today' => $alreadyCheckedInToday,
            'select_shift_on_qr' => $employee ? $employee->shouldSelectShiftOnQr() : false,
            'require_late_explanation' => $employee ? $employee->requiresLateExplanation() : false,
            'require_early_leave_request' => $employee ? $employee->requiresEarlyLeaveRequest() : false,
            'work_start_time' => $todayEmpWindow['start_time'] ?? $employee?->work_start_time,
            'work_end_time' => $todayEmpWindow['end_time'] ?? $employee?->work_end_time,
            'grace_period_minutes' => $employee?->grace_period_minutes ?? 15,
            'active_checkin_branch_id' => $effectiveCheckIn?->branch_id,
            'active_checkin_branch_name' => $effectiveCheckIn?->branch_name,
            'active_checkin_time' => $effectiveCheckIn ? Carbon::parse($effectiveCheckIn->scanned_at)->format('H:i') : null,
            'active_shift_name' => $activeShift?->name,
            'active_shift_end' => $activeSchedule['end_time'] ?? ($todayEmpWindow['end_time'] ?? $employee?->work_end_time),
        ];
    }

    /**
     * İşçinin mobil telefonunda açılan skan səhifəsi.
     */
    public function showScanPage(Request $request, string $token)
    {
        $branch = AttendanceBranch::where('qr_token', $token)
            ->where('is_active', true)
            ->firstOrFail();

        $now = Carbon::now();
        $isHoliday = $this->timeTypeService->isHoliday($now);

        // Bu filial üçün aktiv saatlı smenlər (1-ci smen, 2-ci smen, Full və s.)
        $branchShifts = $this->timeTypeService->getEffectiveTypesForBranch($branch->id, true)
            ->map(function ($t) use ($now, $isHoliday) {
                $sched = $t->resolveScheduleForDate($now, $isHoliday);
                return [
                    'id' => $t->id,
                    'name' => $t->name,
                    'short_code' => $t->short_code,
                    'badge_color' => $t->badge_color ?: '#107c41',
                    'start_time' => $sched['start_time'] ?? $t->start_time,
                    'end_time' => $sched['end_time'] ?? $t->end_time,
                    'grace_period_minutes' => $t->grace_period_minutes ?? 15,
                ];
            })->values();

        // Filialın aktiv işçiləri
        $workers = AttendanceWorker::with('branch')
            ->where('attendance_branch_id', $branch->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Digər filiallardan əvəzedici işçilər (Yalnız aktiv işçilər)
        $allWorkers = AttendanceWorker::with('branch')
            ->where('is_active', true)
            ->where(function ($q) use ($branch) {
                $q->whereNull('attendance_branch_id')
                  ->orWhere('attendance_branch_id', '!=', $branch->id);
            })
            ->orderBy('name')
            ->get();

        $isPinRequired = AttendanceSetting::isPinRequired();
        $isSingleDevice = AttendanceSetting::isSingleDeviceEnforced();
        $allowedRadius = (int) AttendanceSetting::get('default_radius_meters', 100);

        // Bütün aktiv işçilərin Employee profillərini 1 sorğu ilə öncədən yükləyirik
        $employeesByPortalId = Employee::with('workerTypes')->get()->keyBy(fn ($e) => $e->portal_worker_id ?: $e->id);

        $workersMeta = [];
        foreach ($workers->merge($allWorkers)->unique('id') as $w) {
            $emp = $w->portal_worker_id ? $employeesByPortalId->get($w->portal_worker_id) : null;
            $workersMeta[$w->id] = $this->buildWorkerPayload($w, $branch, $isHoliday, $emp);
        }

        // Təhkim olunmuş aktiv işçilər xəritəsi (Client-side sürətli və oflayn tanınma üçün)
        $boundWorkers = AttendanceWorker::with('branch')
            ->whereNotNull('registered_device_uuid')
            ->where('is_active', true)
            ->get()
            ->mapWithKeys(function ($w) use ($branch, $isHoliday, $employeesByPortalId, $workersMeta) {
                $payload = $workersMeta[$w->id] ?? $this->buildWorkerPayload(
                    $w,
                    $branch,
                    $isHoliday,
                    $w->portal_worker_id ? $employeesByPortalId->get($w->portal_worker_id) : null
                );
                return [$w->registered_device_uuid => $payload];
            });

        // Cookie vasitəsilə server-side avtomatik tanınma (əgər mövcuddursa)
        $cookieDeviceUuid = $request->cookie('pg_att_device_uuid');
        $recognizedWorker = null;
        if (!empty($cookieDeviceUuid) && isset($boundWorkers[$cookieDeviceUuid])) {
            $recognizedWorker = $boundWorkers[$cookieDeviceUuid];
        }

        return response()
            ->view('attendance.scan', compact(
                'branch',
                'workers',
                'allWorkers',
                'branchShifts',
                'workersMeta',
                'isPinRequired',
                'isSingleDevice',
                'allowedRadius',
                'boundWorkers',
                'recognizedWorker'
            ))
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => 'Sat, 01 Jan 2000 00:00:00 GMT',
            ]);
    }

    /**
     * Cihaz UUID əsasında işçini axtarır (Fallback AJAX lookup).
     */
    public function lookupDevice(Request $request, string $token): JsonResponse
    {
        $deviceUuid = $request->input('device_uuid') ?: $request->cookie('pg_att_device_uuid');
        if (empty($deviceUuid)) {
            return response()->json(['found' => false]);
        }

        $branch = AttendanceBranch::where('qr_token', $token)->first();
        if (!$branch) {
            return response()->json(['found' => false]);
        }

        $worker = AttendanceWorker::with('branch')
            ->where('registered_device_uuid', $deviceUuid)
            ->where('is_active', true)
            ->first();

        if (!$worker) {
            return response()->json(['found' => false]);
        }

        $isHoliday = $this->timeTypeService->isHoliday(Carbon::now());

        return response()->json([
            'found' => true,
            'worker' => $this->buildWorkerPayload($worker, $branch, $isHoliday),
        ])->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * İşçinin giriş/çıxış/qısa ayrılma sorğusunu təsdiqləyir (AJAX).
     */
    public function submitAttendance(Request $request, string $token): JsonResponse
    {
        $request->validate([
            'worker_id' => 'required|integer',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'pin_code' => 'nullable|string|max:10',
            'device_uuid' => 'nullable|string|max:100',
            'device_model' => 'nullable|string|max:150',
            'type' => 'nullable|in:check_in,check_out,break_out,break_in',
            'worker_time_type_id' => 'nullable|integer|exists:worker_time_types,id',
            'reason' => 'nullable|string|max:1000',
        ]);

        $ip = $request->ip();
        $userAgent = $request->userAgent();

        $result = $this->attendanceService->processAttendance(
            branchToken: $token,
            workerId: (int) $request->input('worker_id'),
            pinCode: $request->input('pin_code'),
            userLat: $request->filled('latitude') ? (float) $request->input('latitude') : null,
            userLng: $request->filled('longitude') ? (float) $request->input('longitude') : null,
            deviceUuid: $request->input('device_uuid'),
            deviceModel: $request->input('device_model'),
            ipAddress: $ip,
            userAgent: $userAgent,
            forceType: $request->input('type'),
            workerTimeTypeId: $request->filled('worker_time_type_id') ? (int) $request->input('worker_time_type_id') : null,
            reason: $request->input('reason')
        );

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * Filialın QR kodunun SVG/PNG təsvirini qaytarır.
     */
    public function qrImage(string $token): Response
    {
        $branch = AttendanceBranch::where('qr_token', $token)->firstOrFail();
        $scanUrl = route('attendance.scan', ['token' => $branch->qr_token]);

        $svg = (string) QrCode::format('svg')
            ->size(350)
            ->margin(1)
            ->generate($scanUrl);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-cache, private',
        ]);
    }

    /**
     * Filialın QR kodunu fayl olaraq yükləmə.
     */
    public function qrDownload(string $token): Response
    {
        $branch = AttendanceBranch::where('qr_token', $token)->firstOrFail();
        $scanUrl = route('attendance.scan', ['token' => $branch->qr_token]);

        $svg = (string) QrCode::format('svg')
            ->size(600)
            ->margin(2)
            ->generate($scanUrl);

        $fileName = 'QR_' . Str::slug($branch->name) . '.svg';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * QR print yönləndirməsi (artıq yalnız birbaşa sadə QR endirilir).
     */
    public function qrPrint(string $token)
    {
        return $this->qrDownload($token);
    }
}
