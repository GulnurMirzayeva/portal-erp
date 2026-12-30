<?php

namespace App\Http\Controllers;

use App\Models\AttendanceBranch;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BranchScheduleController extends Controller
{
    /**
     * TT §3.3 — Filial qrafikində konkret işçi + gün xanasını yadda saxlayır.
     */
    public function saveCell(Request $request, AttendanceBranch $branch): RedirectResponse
    {
        $user = $request->user();
        if (!$user->can('schedule.edit') && !$user->hasAnyRole(['Admin', 'Owner', 'Director', 'Curator', 'BranchAdmin'])) {
            abort(403);
        }

        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'shift_number' => 'nullable|in:1,2,3,off,clear',
            'role_slot' => 'nullable|in:actor,reception',
            'is_branch_admin' => 'nullable|boolean',
            'is_substitution' => 'nullable|boolean',
            'note' => 'nullable|string|max:255',
            'mode' => 'nullable|in:week,month',
            'start' => 'nullable|date',
        ]);

        $dateStr = Carbon::parse($validated['date'])->toDateString();
        $shiftRaw = $validated['shift_number'] ?? 'off';

        if ($shiftRaw === 'clear') {
            EmployeeSchedule::where('attendance_branch_id', $branch->id)
                ->where('employee_id', (int) $validated['employee_id'])
                ->whereDate('date', $dateStr)
                ->delete();

            return $this->redirectBackToSchedule($branch, $request, 'Qrafik xanası təmizləndi.');
        }

        $shiftNum = in_array((string) $shiftRaw, ['1', '2', '3'], true) ? (int) $shiftRaw : null;
        $isDouble = $shiftNum === EmployeeSchedule::SHIFT_DOUBLE;
        $isBranchAdmin = $shiftNum !== null && $request->boolean('is_branch_admin');
        $isSubstitution = $shiftNum !== null && $request->boolean('is_substitution');

        // Eyni filialda eyni gündə yalnız 1 admin təyin edilə bilər (TT §3.1)
        if ($isBranchAdmin) {
            EmployeeSchedule::where('attendance_branch_id', $branch->id)
                ->whereDate('date', $dateStr)
                ->where('employee_id', '!=', (int) $validated['employee_id'])
                ->where('is_branch_admin', true)
                ->update(['is_branch_admin' => false]);
        }

        $existing = EmployeeSchedule::where('employee_id', (int) $validated['employee_id'])
            ->whereDate('date', $dateStr)
            ->first();

        $payload = [
            'employee_id' => (int) $validated['employee_id'],
            'attendance_branch_id' => $branch->id,
            'date' => $dateStr,
            'shift_number' => $shiftNum,
            'role_slot' => $shiftNum ? ($validated['role_slot'] ?: EmployeeSchedule::ROLE_ACTOR) : null,
            'is_branch_admin' => $isBranchAdmin,
            'is_substitution' => $isSubstitution,
            'is_double_shift' => $isDouble,
            'approval_status' => EmployeeSchedule::APPROVAL_APPROVED,
            'approved_by_user_id' => $user->id,
            'status_code' => $shiftNum === null ? 'Off' : null,
            'source' => 'manual',
            'is_edited' => true,
            'edited_by_user_id' => $user->id,
            'edited_at' => now(),
            'note' => $validated['note'] ?? null,
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            EmployeeSchedule::create($payload);
        }

        return $this->redirectBackToSchedule($branch, $request, 'Qrafik yeniləndi.');
    }

    /**
     * TT §3.3 — Başqa filialdan əvəzedici əməkdaşı bu filialın qrafikinə əlavə edir (admin təsdiqi ilə).
     */
    public function addSubstitute(Request $request, AttendanceBranch $branch): RedirectResponse
    {
        $user = $request->user();
        if (!$user->can('schedule.edit') && !$user->hasAnyRole(['Admin', 'Owner', 'Director', 'Curator', 'BranchAdmin'])) {
            abort(403);
        }

        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date' => 'required|date',
            'shift_number' => 'required|in:1,2,3',
            'role_slot' => 'required|in:actor,reception',
            'note' => 'nullable|string|max:255',
            'mode' => 'nullable|in:week,month',
            'start' => 'nullable|date',
        ]);

        $dateStr = Carbon::parse($validated['date'])->toDateString();
        $shiftNum = (int) $validated['shift_number'];
        $employee = Employee::findOrFail((int) $validated['employee_id']);

        $existing = EmployeeSchedule::where('employee_id', $employee->id)
            ->whereDate('date', $dateStr)
            ->first();

        $payload = [
            'employee_id' => $employee->id,
            'attendance_branch_id' => $branch->id,
            'date' => $dateStr,
            'shift_number' => $shiftNum,
            'role_slot' => $validated['role_slot'],
            'is_branch_admin' => false,
            'is_substitution' => true,
            'is_double_shift' => $shiftNum === EmployeeSchedule::SHIFT_DOUBLE,
            'approval_status' => EmployeeSchedule::APPROVAL_APPROVED,
            'approved_by_user_id' => $user->id,
            'status_code' => null,
            'source' => 'substitution',
            'is_edited' => true,
            'edited_by_user_id' => $user->id,
            'edited_at' => now(),
            'note' => $validated['note'] ?? 'Əvəzetmə (başqa filialdan)',
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            EmployeeSchedule::create($payload);
        }

        return $this->redirectBackToSchedule($branch, $request, "«{$employee->full_name}» əvəzedici kimi qrafikə əlavə edildi.");
    }

    /**
     * Qrafikdən kənar çıxış sorğusunu təsdiqləyir və ya rədd edir.
     */
    public function updateApproval(Request $request, AttendanceBranch $branch, EmployeeSchedule $schedule): RedirectResponse
    {
        $user = $request->user();
        if (!$user->can('schedule.edit') && !$user->hasAnyRole(['Admin', 'Owner', 'Director', 'Curator', 'BranchAdmin'])) {
            abort(403);
        }

        if ((int) $schedule->attendance_branch_id !== (int) $branch->id) {
            abort(404);
        }

        $validated = $request->validate([
            'approval_status' => 'required|in:approved,rejected',
        ]);

        $schedule->update([
            'approval_status' => $validated['approval_status'],
            'approved_by_user_id' => $user->id,
        ]);

        return $this->redirectBackToSchedule($branch, $request, 'Qrafik sorğusunun statusu yeniləndi.');
    }

    private function redirectBackToSchedule(AttendanceBranch $branch, Request $request, string $message): RedirectResponse
    {
        return redirect()
            ->route('branches.show', array_filter([
                'branch' => $branch->id,
                'tab' => 'schedule',
                'mode' => $request->input('mode', 'week'),
                'start' => $request->input('start'),
            ]))
            ->with('success', $message);
    }
}
