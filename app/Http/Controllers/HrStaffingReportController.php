<?php

namespace App\Http\Controllers;

use App\Models\AttendanceBranch;
use App\Models\BranchMonthlyStaffingPlan;
use App\Services\HrStaffingReportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrStaffingReportController extends Controller
{
    public function __construct(
        protected HrStaffingReportService $reportService
    ) {}

    /**
     * HR Aylıq Ştat və Komplektləşdirmə Cədvəli (İllik matris + seçilmiş ayın detalı).
     */
    public function index(Request $request): View
    {
        $now = Carbon::now();
        $year = (int) $request->query('year', $now->year);
        $year = max(2020, min(2035, $year));

        $month = (int) $request->query('month', $now->month);
        $month = max(1, min(12, $month));

        $user = $request->user();
        $report = $this->reportService->buildReport($user, $year, $month);

        $canEditPlan = $user->hasAnyRole(['Admin', 'Owner', 'Director', 'HR'])
            || $user->can('employees.edit')
            || $user->can('staffing.manage');

        $years = range($now->year - 2, $now->year + 1);

        return view('hr_staffing.index', [
            'report' => $report,
            'years' => $years,
            'canEditPlan' => $canEditPlan,
        ]);
    }

    /**
     * Konkret filial + il + ay üçün "Ümumi ştat" planını əl ilə təyin edir (və ya sıfırlayır).
     */
    public function savePlan(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (!$user->hasAnyRole(['Admin', 'Owner', 'Director', 'HR']) && !$user->can('employees.edit') && !$user->can('staffing.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'attendance_branch_id' => 'required|exists:attendance_branches,id',
            'year' => 'required|integer|min:2020|max:2035',
            'month' => 'required|integer|min:1|max:12',
            'planned_headcount' => 'nullable|integer|min:0|max:500',
            'note' => 'nullable|string|max:255',
            'reset_to_auto' => 'nullable|boolean',
        ]);

        $branchId = (int) $validated['attendance_branch_id'];
        if (!$user->canAccessBranch($branchId)) {
            abort(403, 'Bu filiala çıxış hüququnuz yoxdur.');
        }

        $branch = AttendanceBranch::findOrFail($branchId);

        if ($request->boolean('reset_to_auto') || $validated['planned_headcount'] === null) {
            BranchMonthlyStaffingPlan::where('attendance_branch_id', $branchId)
                ->where('year', (int) $validated['year'])
                ->where('month', (int) $validated['month'])
                ->delete();

            $msg = "«{$branch->name}» filialının ştat planı avtomatik hesablamaya qaytarıldı.";
        } else {
            BranchMonthlyStaffingPlan::updateOrCreate(
                [
                    'attendance_branch_id' => $branchId,
                    'year' => (int) $validated['year'],
                    'month' => (int) $validated['month'],
                ],
                [
                    'planned_headcount' => (int) $validated['planned_headcount'],
                    'note' => $validated['note'] ?? null,
                    'updated_by_user_id' => $user->id,
                ]
            );

            $msg = "«{$branch->name}» filialı üçün ümumi ştat ({$validated['planned_headcount']} nəfər) yadda saxlanıldı.";
        }

        return redirect()
            ->route('hr-staffing.index', ['year' => $validated['year'], 'month' => $validated['month']])
            ->with('success', $msg);
    }

    /**
     * Excel (.xlsx) ixrac.
     */
    public function export(Request $request): StreamedResponse
    {
        $now = Carbon::now();
        $year = max(2020, min(2035, (int) $request->query('year', $now->year)));
        $month = max(1, min(12, (int) $request->query('month', $now->month)));

        $report = $this->reportService->buildReport($request->user(), $year, $month);
        $spreadsheet = $this->reportService->buildSpreadsheet($report);

        $fileName = sprintf('HR_Shtat_Cedveli_%d_%02d.xlsx', $year, $month);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
