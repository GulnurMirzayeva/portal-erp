<?php

namespace App\Services;

use App\Models\AttendanceBranch;
use App\Models\AttendanceLog;
use App\Models\AttendanceWorker;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BranchStructureService
{
    private const NON_SHIFT_ROLE_SLUGS = ['kurator', 'texnik', 'technician', 'xadime', 'cleaner', 'xadimə'];

    public function __construct(
        protected StaffingService $staffingService
    ) {}

    /**
     * TT §2.4 — Filialın verilmiş tarix üçün oyun sayına görə avtomatik qurulan canlı struktur sxemini hazırlayır.
     */
    public function build(AttendanceBranch $branch, Carbon $date, ?int $catalogGamesFallback = null): array
    {
        $dateStr = $date->toDateString();
        $staffing = $this->staffingService->resolveForBranch($branch, $date, $catalogGamesFallback);

        // Filialın aktiv/məzuniyyətdə/stajçı işçiləri
        $branchEmployees = Employee::with(['workerTypes', 'branches'])
            ->whereHas('branches', fn ($q) => $q->where('attendance_branches.id', $branch->id))
            ->whereNotIn('status', [Employee::STATUS_DISMISSED, Employee::STATUS_INACTIVE])
            ->orderBy('full_name')
            ->get();

        // Həmin günün qrafiki
        $schedules = EmployeeSchedule::with(['employee.workerTypes', 'timeType'])
            ->where('attendance_branch_id', $branch->id)
            ->whereDate('date', $dateStr)
            ->get();

        // Həmin günün uğurlu QR giriş/çıxış logları
        $logs = AttendanceLog::with(['worker', 'timeType'])
            ->where('branch_id', $branch->id)
            ->whereDate('date', $dateStr)
            ->where('status', 'success')
            ->orderBy('scanned_at')
            ->get();

        // AttendanceWorker -> Employee xəritəsi
        $workerToEmployeeId = $this->buildWorkerEmployeeMap($branchEmployees, $logs);

        // Hər əməkdaş üçün günün giriş/çıxış xülasəsi
        $attendanceByEmployee = $this->summarizeAttendanceByEmployee($logs, $workerToEmployeeId);

        // Stajçılar və növbəsiz əməkdaşlar (yan siyahı — ştatda yer tutmur!)
        $interns = collect();
        $nonShiftStaff = collect();
        $shiftCandidates = [
            1 => ['actor' => collect(), 'reception' => collect()],
            2 => ['actor' => collect(), 'reception' => collect()],
        ];

        $assignedIdsInShift = [];
        $scheduledAdminCard = null;

        // 1. Qrafikdən gələn təyinatları bölüşdürürük
        foreach ($schedules as $sched) {
            if ($sched->approval_status === EmployeeSchedule::APPROVAL_REJECTED) {
                continue;
            }
            if ($sched->shift_number === null && mb_strtolower((string) $sched->status_code) === 'off') {
                continue;
            }

            $emp = $sched->employee;
            if (!$emp) {
                continue;
            }

            if (!$emp->occupiesStaffSlot()) {
                $interns->push($this->formatPersonCard($emp, $attendanceByEmployee[$emp->id] ?? null, $sched->status_code));
                continue;
            }

            if ($this->isNonShiftEmployee($emp)) {
                $nonShiftStaff->push($this->formatPersonCard($emp, $attendanceByEmployee[$emp->id] ?? null, $sched->status_code));
                continue;
            }

            $card = $this->formatPersonCard($emp, $attendanceByEmployee[$emp->id] ?? null, $sched->status_code);
            $card['is_branch_admin'] = (bool) $sched->is_branch_admin;
            $card['is_substitution'] = (bool) $sched->is_substitution;
            $card['is_double_shift'] = (bool) ($sched->is_double_shift || $sched->shift_number === EmployeeSchedule::SHIFT_DOUBLE);

            if ($sched->is_branch_admin) {
                $scheduledAdminCard = $card;
            }

            $roleSlot = $sched->role_slot ?: $this->detectRoleSlot($emp);
            $targetShifts = [];
            if ($sched->shift_number === EmployeeSchedule::SHIFT_DOUBLE || $sched->is_double_shift) {
                $targetShifts = [1, 2];
            } elseif (in_array($sched->shift_number, [1, 2], true)) {
                $targetShifts = [$sched->shift_number];
            } else {
                $targetShifts = [$this->detectShiftNumber($sched->timeType?->name, $sched->timeType?->start_time, $branch->shift_boundary_time ?: '17:00')];
            }

            foreach ($targetShifts as $shiftNum) {
                $shiftCandidates[$shiftNum][$roleSlot]->push($card);
                $assignedIdsInShift[$emp->id . '_' . $shiftNum] = true;
            }
        }

        // 2. Qrafikdə olmayan, amma həmin gün QR ilə giriş etmiş əməkdaşları əlavə edirik
        foreach ($attendanceByEmployee as $empId => $att) {
            $emp = $branchEmployees->firstWhere('id', $empId) ?: Employee::with('workerTypes')->find($empId);
            if (!$emp) {
                continue;
            }

            if (!$emp->occupiesStaffSlot()) {
                if (!$interns->contains('employee_id', $emp->id)) {
                    $interns->push($this->formatPersonCard($emp, $att));
                }
                continue;
            }

            if ($this->isNonShiftEmployee($emp)) {
                if (!$nonShiftStaff->contains('employee_id', $emp->id)) {
                    $nonShiftStaff->push($this->formatPersonCard($emp, $att));
                }
                continue;
            }

            $shiftNum = $this->detectShiftNumber($att['shift_name'] ?? null, $att['check_in_time'] ?? null, $branch->shift_boundary_time ?: '17:00');
            if (!isset($assignedIdsInShift[$emp->id . '_' . $shiftNum])) {
                $roleSlot = $this->detectRoleSlot($emp);
                $shiftCandidates[$shiftNum][$roleSlot]->push($this->formatPersonCard($emp, $att));
                $assignedIdsInShift[$emp->id . '_' . $shiftNum] = true;
            }
        }

        // 3. Filialın stajçıları və növbəsiz əməkdaşları (hələ siyahıda olmayanlar da görünsün)
        foreach ($branchEmployees as $emp) {
            if (!$emp->occupiesStaffSlot() && !$interns->contains('employee_id', $emp->id)) {
                $interns->push($this->formatPersonCard($emp, $attendanceByEmployee[$emp->id] ?? null));
            } elseif ($this->isNonShiftEmployee($emp) && !$nonShiftStaff->contains('employee_id', $emp->id)) {
                $nonShiftStaff->push($this->formatPersonCard($emp, $attendanceByEmployee[$emp->id] ?? null));
            }
        }

        // 4. Hər iki növbə üçün ştat xanalarını (boş / dolu) qururuq
        $shifts = [];
        $totalAssigned = 0;
        $totalArrived = 0;

        foreach ([1, 2] as $shiftNum) {
            $actorSlots = $this->fillSlots($staffing['actors_per_shift'], $shiftCandidates[$shiftNum]['actor'], 'Aktyor');
            $receptionSlots = $this->fillSlots($staffing['receptionists_per_shift'], $shiftCandidates[$shiftNum]['reception'], 'Resepşn');

            foreach (array_merge($actorSlots, $receptionSlots) as $slot) {
                if (!$slot['is_empty']) {
                    $totalAssigned++;
                    if (in_array($slot['status'], ['on_shift', 'left'], true)) {
                        $totalArrived++;
                    }
                }
            }

            $shifts[$shiftNum] = [
                'number' => $shiftNum,
                'label' => $shiftNum === 1 ? __('erp.shifts.first') : __('erp.shifts.second'),
                'actors' => $actorSlots,
                'receptionists' => $receptionSlots,
            ];
        }

        return [
            'date' => $dateStr,
            'staffing' => $staffing,
            'curator' => $branch->curator ? $this->formatPersonCard($branch->curator, $attendanceByEmployee[$branch->curator->id] ?? null) : null,
            'branch_admin' => $scheduledAdminCard ?: ($branch->branchAdmin ? $this->formatPersonCard($branch->branchAdmin, $attendanceByEmployee[$branch->branchAdmin->id] ?? null) : null),
            'shifts' => $shifts,
            'non_shift_staff' => $nonShiftStaff->values(),
            'interns' => $interns->values(),
            'summary' => [
                'planned' => $staffing['daily_total'],
                'assigned' => $totalAssigned,
                'arrived' => $totalArrived,
            ],
        ];
    }

    private function fillSlots(int $requiredCount, Collection $candidates, string $slotLabel): array
    {
        $slots = [];
        $list = $candidates->values();

        for ($i = 0; $i < $requiredCount; $i++) {
            if (isset($list[$i])) {
                $slots[] = array_merge($list[$i], [
                    'slot_index' => $i + 1,
                    'slot_label' => $slotLabel,
                    'is_empty' => false,
                ]);
            } else {
                $slots[] = [
                    'slot_index' => $i + 1,
                    'slot_label' => $slotLabel,
                    'is_empty' => true,
                    'status' => 'empty',
                    'status_label' => __('erp.shift_statuses.empty'),
                ];
            }
        }

        return $slots;
    }

    private function formatPersonCard(Employee $emp, ?array $att = null, ?string $scheduleStatusCode = null): array
    {
        $isVacation = $emp->status === Employee::STATUS_ON_VACATION
            || $emp->status === Employee::STATUS_SICK_LEAVE
            || in_array(mb_strtolower((string) $scheduleStatusCode), ['m', 'məz', 'mez', 'x', 'xəstə'], true);

        if ($isVacation) {
            $status = 'on_vacation';
        } elseif (!empty($att['check_out_time'])) {
            $status = 'left';
        } elseif (!empty($att['check_in_time'])) {
            $status = 'on_shift';
        } else {
            $status = 'absent';
        }

        $primaryRole = $emp->resolvedPrimaryRole();

        return [
            'employee_id' => $emp->id,
            'name' => $emp->full_name,
            'photo_url' => $emp->photo_url,
            'initials' => mb_strtoupper(mb_substr($emp->first_name ?: $emp->full_name, 0, 1)),
            'role_name' => $primaryRole?->name ?? 'Əməkdaş',
            'is_intern' => !$emp->occupiesStaffSlot(),
            'check_in_time' => $att['check_in_time'] ?? null,
            'check_out_time' => $att['check_out_time'] ?? null,
            'late_minutes' => (int) ($att['late_minutes'] ?? 0),
            'status' => $status,
            'status_label' => __('erp.shift_statuses.' . $status),
        ];
    }

    private function buildWorkerEmployeeMap(Collection $employees, Collection $logs): array
    {
        $byPortalId = [];
        foreach ($employees as $emp) {
            $byPortalId[$emp->id] = $emp->id;
            if ($emp->portal_worker_id) {
                $byPortalId[(int) $emp->portal_worker_id] = $emp->id;
            }
        }

        $map = [];
        foreach ($logs as $log) {
            $w = $log->worker;
            if (!$w) {
                continue;
            }
            $pid = (int) ($w->portal_worker_id ?? 0);
            if ($pid && isset($byPortalId[$pid])) {
                $map[$w->id] = $byPortalId[$pid];
            } elseif ($pid) {
                $map[$w->id] = $pid;
            }
        }

        return $map;
    }

    private function summarizeAttendanceByEmployee(Collection $logs, array $workerToEmployeeId): array
    {
        $summary = [];

        foreach ($logs as $log) {
            $empId = $workerToEmployeeId[$log->worker_id] ?? null;
            if (!$empId) {
                continue;
            }

            if (!isset($summary[$empId])) {
                $summary[$empId] = [
                    'check_in_time' => null,
                    'check_out_time' => null,
                    'late_minutes' => 0,
                    'shift_name' => $log->timeType?->name,
                ];
            }

            if ($log->type === 'check_in' && $summary[$empId]['check_in_time'] === null) {
                $summary[$empId]['check_in_time'] = Carbon::parse($log->scanned_at)->format('H:i');
                $summary[$empId]['late_minutes'] = (int) ($log->late_minutes ?? 0);
                if ($log->timeType) {
                    $summary[$empId]['shift_name'] = $log->timeType->name;
                }
            } elseif ($log->type === 'check_out') {
                $summary[$empId]['check_out_time'] = Carbon::parse($log->scanned_at)->format('H:i');
            }
        }

        return $summary;
    }

    private function isNonShiftEmployee(Employee $emp): bool
    {
        $types = $emp->relationLoaded('workerTypes') ? $emp->workerTypes : $emp->workerTypes()->get();
        if ($types->isEmpty()) {
            return false;
        }

        foreach ($types as $t) {
            $slug = mb_strtolower((string) $t->slug);
            $name = mb_strtolower((string) $t->name);
            if (in_array($slug, self::NON_SHIFT_ROLE_SLUGS, true) || in_array($name, self::NON_SHIFT_ROLE_SLUGS, true)) {
                return true;
            }
        }

        return false;
    }

    private function detectRoleSlot(Employee $emp): string
    {
        $primary = $emp->resolvedPrimaryRole();
        $slug = mb_strtolower((string) ($primary?->slug ?? ''));
        $name = mb_strtolower((string) ($primary?->name ?? ''));
        $saleSlot = mb_strtolower((string) ($primary?->sale_slot_key ?? ''));

        if ($saleSlot === 'receptionists' || str_contains($slug, 'resep') || str_contains($name, 'resep')) {
            return 'reception';
        }

        return 'actor';
    }

    private function detectShiftNumber(?string $shiftName, ?string $timeStr, string $boundary = '17:00'): int
    {
        if ($shiftName) {
            $lower = mb_strtolower($shiftName);
            if (str_contains($lower, '2') || str_contains($lower, 'ikinci') || str_contains($lower, 'axşam')) {
                return 2;
            }
            if (str_contains($lower, '1') || str_contains($lower, 'birinci') || str_contains($lower, 'səhər')) {
                return 1;
            }
        }

        if ($timeStr && strcmp(substr($timeStr, 0, 5), $boundary) >= 0) {
            return 2;
        }

        return 1;
    }
}
