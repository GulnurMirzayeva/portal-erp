<?php

namespace App\Services;

use App\Models\AttendanceBranch;
use App\Models\BranchMonthlyStaffingPlan;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class HrStaffingReportService
{
    public const MONTH_NAMES_AZ = [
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
    ];

    public const MONTH_SHORT_AZ = [
        1 => 'Yan',
        2 => 'Fev',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'May',
        6 => 'İyn',
        7 => 'İyl',
        8 => 'Avq',
        9 => 'Sen',
        10 => 'Okt',
        11 => 'Noy',
        12 => 'Dek',
    ];

    public function __construct(
        protected StaffingService $staffingService
    ) {}

    /**
     * İllik (Yan–Dek) matris və seçilmiş ay üzrə detallı HR ştat hesabatını qurur.
     */
    public function buildReport(User $user, int $year, int $selectedMonth): array
    {
        $branches = AttendanceBranch::accessibleBy($user)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $branchIds = $branches->pluck('id')->all();

        // Həmin il üçün bütün əl ilə təyin edilmiş (override) aylıq ştat planları
        $customPlans = BranchMonthlyStaffingPlan::whereIn('attendance_branch_id', $branchIds)
            ->where('year', $year)
            ->get()
            ->keyBy(fn ($p) => $p->attendance_branch_id . '_' . $p->month);

        // Filiallara bağlı bütün işçilər (işdən çıxanlar daxil — tarixi aylarda işləyiblərsə sayılmalıdırlar!)
        $employees = Employee::with(['branches', 'workerTypes'])
            ->whereHas('branches', fn ($q) => $q->whereIn('attendance_branches.id', $branchIds))
            ->get();

        // İşçiləri əsas filialına görə qruplaşdırırıq (hər işçi yalnız 1 əsas filialda ştat tutur)
        $employeesByBranch = [];
        foreach ($employees as $emp) {
            $primaryBranch = $emp->branches->firstWhere('pivot.is_primary', true) ?: $emp->branches->first();
            if ($primaryBranch && in_array($primaryBranch->id, $branchIds, true)) {
                $employeesByBranch[$primaryBranch->id][] = $emp;
            }
        }

        $matrixRows = [];
        $monthDetails = [];
        $kpi = [
            'planned' => 0,
            'actual' => 0,
            'missing' => 0,
            'surplus' => 0,
            'interns' => 0,
            'fill_rate' => 0,
        ];

        $monthlyTotals = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyTotals[$m] = ['planned' => 0, 'actual' => 0, 'diff' => 0];
        }

        foreach ($branches as $branch) {
            $branchEmps = $employeesByBranch[$branch->id] ?? [];
            $monthsData = [];

            for ($m = 1; $m <= 12; $m++) {
                $monthStart = Carbon::create($year, $m, 1)->startOfDay();
                $monthEnd = $monthStart->copy()->endOfMonth()->endOfDay();

                $planKey = $branch->id . '_' . $m;
                $customPlan = $customPlans->get($planKey);

                if ($customPlan) {
                    $planned = (int) $customPlan->planned_headcount;
                    $isCustom = true;
                    $planNote = $customPlan->note;
                } else {
                    $auto = $this->staffingService->resolveForBranch($branch, $monthEnd);
                    $planned = (int) $auto['daily_total'];
                    $isCustom = false;
                    $planNote = null;
                }

                $activeStaff = [];
                $internStaff = [];

                foreach ($branchEmps as $emp) {
                    if (!$this->wasEmployeeActiveInMonth($emp, $monthStart, $monthEnd)) {
                        continue;
                    }

                    if ($emp->occupiesStaffSlot()) {
                        $activeStaff[] = $emp;
                    } else {
                        $internStaff[] = $emp;
                    }
                }

                $actual = count($activeStaff);
                $internsCount = count($internStaff);
                $diff = $actual - $planned; // mənfi => çatışmır, müsbət => artıq
                $missing = $diff < 0 ? abs($diff) : 0;
                $surplus = $diff > 0 ? $diff : 0;
                $fillRate = $planned > 0 ? (int) round(($actual / $planned) * 100) : ($actual > 0 ? 100 : 0);

                $cell = [
                    'month' => $m,
                    'planned' => $planned,
                    'is_custom' => $isCustom,
                    'plan_note' => $planNote,
                    'actual' => $actual,
                    'interns' => $internsCount,
                    'diff' => $diff,
                    'missing' => $missing,
                    'surplus' => $surplus,
                    'fill_rate' => $fillRate,
                ];

                $monthsData[$m] = $cell;

                $monthlyTotals[$m]['planned'] += $planned;
                $monthlyTotals[$m]['actual'] += $actual;
                $monthlyTotals[$m]['diff'] += $diff;

                if ($m === $selectedMonth) {
                    $monthDetails[] = array_merge($cell, [
                        'branch' => $branch,
                        'staff_list' => collect($activeStaff)->map(fn (Employee $e) => [
                            'id' => $e->id,
                            'name' => $e->full_name,
                            'role' => $e->resolvedPrimaryRole()?->name ?? 'Əməkdaş',
                            'hire_date' => $e->hire_date?->format('d.m.Y'),
                            'status_label' => $e->status_label,
                        ])->values()->all(),
                        'intern_list' => collect($internStaff)->map(fn (Employee $e) => [
                            'id' => $e->id,
                            'name' => $e->full_name,
                            'role' => $e->resolvedPrimaryRole()?->name ?? 'Stajçı',
                            'hire_date' => $e->hire_date?->format('d.m.Y'),
                        ])->values()->all(),
                    ]);

                    $kpi['planned'] += $planned;
                    $kpi['actual'] += $actual;
                    $kpi['missing'] += $missing;
                    $kpi['surplus'] += $surplus;
                    $kpi['interns'] += $internsCount;
                }
            }

            $matrixRows[] = [
                'branch' => $branch,
                'months' => $monthsData,
            ];
        }

        $kpi['fill_rate'] = $kpi['planned'] > 0
            ? (int) round(($kpi['actual'] / $kpi['planned']) * 100)
            : 0;

        return [
            'year' => $year,
            'selected_month' => $selectedMonth,
            'selected_month_name' => self::MONTH_NAMES_AZ[$selectedMonth] ?? (string) $selectedMonth,
            'month_names' => self::MONTH_NAMES_AZ,
            'month_short_names' => self::MONTH_SHORT_AZ,
            'kpi' => $kpi,
            'month_details' => $monthDetails,
            'matrix_rows' => $matrixRows,
            'monthly_totals' => $monthlyTotals,
        ];
    }

    /**
     * İşçi verilmiş ay ərzində (ən azı 1 gün) aktiv olubmu?
     */
    private function wasEmployeeActiveInMonth(Employee $emp, Carbon $monthStart, Carbon $monthEnd): bool
    {
        if ($emp->status === Employee::STATUS_INACTIVE) {
            return false;
        }

        if ($emp->hire_date && $emp->hire_date->gt($monthEnd)) {
            return false;
        }

        if ($emp->dismissal_date && $emp->dismissal_date->lt($monthStart)) {
            return false;
        }

        // İşdən çıxıb statusunda olub dismissal_date yazılmayıbsa, yalnız indiki və gələcək aylarda sayılmasın
        if ($emp->status === Employee::STATUS_DISMISSED && !$emp->dismissal_date) {
            return false;
        }

        return true;
    }

    /**
     * Excel (.xlsx) faylı yaradır (2 vərəq: Seçilmiş Ay + İllik Matris).
     */
    public function buildSpreadsheet(array $report): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        // 1-ci vərəq: Seçilmiş ayın detallı cədvəli
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle($report['selected_month_name'] . ' ' . $report['year']);

        $headers1 = ['Filial', 'Ümumi ştat (Plan)', 'Faktiki işçi', 'Çatışmayan / Artıq', 'Stajçı (ştatdan kənar)', 'Doluluq %', 'Qeyd'];
        $sheet1->fromArray($headers1, null, 'A1');
        $this->styleHeaderRow($sheet1, 'A1:G1');

        $rowNum = 2;
        foreach ($report['month_details'] as $item) {
            $diffLabel = $item['diff'] < 0
                ? $item['diff'] . ' (çatışmır)'
                : ($item['diff'] > 0 ? '+' . $item['diff'] . ' (artıq)' : '0 (tam)');

            $sheet1->fromArray([
                $item['branch']->name,
                $item['planned'],
                $item['actual'],
                $diffLabel,
                $item['interns'],
                $item['fill_rate'] . '%',
                $item['plan_note'] ?: ($item['is_custom'] ? 'Əl ilə təyin edilib' : 'Ştat cədvəlindən'),
            ], null, 'A' . $rowNum);
            $rowNum++;
        }

        // Cəmi sətri
        $sheet1->fromArray([
            'CƏMİ',
            $report['kpi']['planned'],
            $report['kpi']['actual'],
            $report['kpi']['actual'] - $report['kpi']['planned'],
            $report['kpi']['interns'],
            $report['kpi']['fill_rate'] . '%',
            '',
        ], null, 'A' . $rowNum);
        $sheet1->getStyle("A{$rowNum}:G{$rowNum}")->getFont()->setBold(true);

        foreach (range('A', 'G') as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }

        // 2-ci vərəq: İllik Matris (Yan–Dek)
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('İllik ' . $report['year']);

        $headers2 = array_merge(['Filial'], array_values(self::MONTH_SHORT_AZ));
        $sheet2->fromArray($headers2, null, 'A1');
        $this->styleHeaderRow($sheet2, 'A1:M1');

        $r2 = 2;
        foreach ($report['matrix_rows'] as $mr) {
            $line = [$mr['branch']->name];
            for ($m = 1; $m <= 12; $m++) {
                $c = $mr['months'][$m];
                $diffStr = $c['diff'] < 0 ? " ({$c['diff']})" : ($c['diff'] > 0 ? " (+{$c['diff']})" : '');
                $line[] = "{$c['actual']}/{$c['planned']}{$diffStr}";
            }
            $sheet2->fromArray($line, null, 'A' . $r2);
            $r2++;
        }

        foreach (range('A', 'M') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    private function styleHeaderRow($sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '107C41']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
    }
}
