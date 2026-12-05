<?php

namespace App\Http\Controllers;

use App\Models\AttendanceBranch;
use App\Models\Employee;
use App\Models\WorkerType;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class OrgStructureController extends Controller
{
    public function index(Request $request)
    {
        $branches = AttendanceBranch::where('is_active', true)
            ->orderBy('name')
            ->get();

        $workerTypes = WorkerType::active()
            ->ordered()
            ->get();

        // Yalnız aktiv işçilər (işdən çıxanlar və deaktivlər göstərilmir)
        $activeEmployees = Employee::with(['workerTypes', 'branches', 'games'])
            ->where('status', 'active')
            ->orderBy('full_name')
            ->get();

        $scopeParam = (string) $request->query('scope', 'all');
        $activeBranch = null;
        if ($scopeParam !== 'all' && $scopeParam !== 'office') {
            $activeBranch = $branches->firstWhere('id', (int) $scopeParam);
            if (!$activeBranch) {
                $scopeParam = 'all';
            }
        }

        // Ofis işçiləri: heç bir filiala bağlı olmayanlar VƏ YA ofis tipli vəzifəsi olanlar
        $officeEmployees = $activeEmployees->filter(function (Employee $emp) {
            if ($emp->branches->isEmpty()) {
                return true;
            }
            return $emp->workerTypes->contains(fn (WorkerType $wt) => $wt->scope === WorkerType::SCOPE_OFFICE);
        })->values();

        // Filial üzrə aktiv işçilər və xülasə kartları
        $branchEmployeesMap = [];
        $branchSummaries = collect();
        foreach ($branches as $branch) {
            $emps = $activeEmployees
                ->filter(fn (Employee $e) => $e->branches->contains('id', $branch->id))
                ->values();
            $branchEmployeesMap[$branch->id] = $emps;

            $curators = $emps->filter(fn (Employee $e) => $this->hasRoleSlug($e, 'kurator'))->values();
            $admins = $emps->filter(fn (Employee $e) => $this->hasRoleSlug($e, 'administrator'))->values();
            $vacantKeyCount = ($curators->isEmpty() ? 1 : 0) + ($admins->isEmpty() ? 1 : 0);

            $branchSummaries->push([
                'branch' => $branch,
                'count' => $emps->count(),
                'intern_count' => $emps->where('is_intern', true)->count(),
                'curators' => $curators,
                'admins' => $admins,
                'vacant_count' => $vacantKeyCount,
            ]);
        }

        // Cari tab-ın data strukturu
        $officeChart = $this->buildOfficeChart($workerTypes, $officeEmployees);
        $branchChart = $activeBranch
            ? $this->buildBranchChart($activeBranch, $workerTypes, $branchEmployeesMap[$activeBranch->id] ?? collect())
            : null;

        // Statistikalar (cari scope üzrə)
        $scopedEmployees = match (true) {
            $scopeParam === 'office' => $officeEmployees,
            $activeBranch !== null => $branchEmployeesMap[$activeBranch->id] ?? collect(),
            default => $activeEmployees,
        };

        $vacantCount = match (true) {
            $scopeParam === 'office' => $officeChart['vacant_count'],
            $activeBranch !== null => $branchChart['vacant_count'],
            default => $officeChart['vacant_count'] + $branchSummaries->sum('vacant_count'),
        };

        $multiRoleEmployees = $scopedEmployees->filter(function (Employee $e) {
            return $e->workerTypes->count() > 1 || $e->branches->count() > 1;
        })->values();

        $stats = [
            'people' => $scopedEmployees->count(),
            'people_caption' => match (true) {
                $scopeParam === 'office' => 'baş ofis üzrə aktiv işçi',
                $activeBranch !== null => 'filial üzrə aktiv işçi',
                default => 'bütün qrup üzrə unikal aktiv işçi',
            },
            'vacant' => $vacantCount,
            'interns' => $scopedEmployees->where('is_intern', true)->count(),
            'multi_role' => $multiRoleEmployees->count(),
        ];

        // Modal üçün işçi JSON xəritəsi
        $canEditEmployees = $request->user()?->hasAnyRole(['Admin', 'HR'])
            || $request->user()?->can('employees.edit');

        $employeeDetailsMap = $activeEmployees->mapWithKeys(function (Employee $e) use ($canEditEmployees) {
            $primaryRole = $e->resolvedPrimaryRole();
            $primaryBranch = $e->branches->firstWhere('pivot.is_primary', true) ?: $e->branches->first();

            return [
                $e->id => [
                    'id' => $e->id,
                    'full_name' => $e->full_name,
                    'phone' => $e->phone,
                    'gender' => $e->gender_label,
                    'is_intern' => (bool) $e->is_intern,
                    'work_hours' => ($e->work_start_time && $e->work_end_time)
                        ? substr($e->work_start_time, 0, 5) . ' - ' . substr($e->work_end_time, 0, 5)
                        : null,
                    'roles' => $e->workerTypes->map(fn (WorkerType $wt) => [
                        'name' => $wt->getNameForGender($e->gender ?? 'male'),
                        'is_primary' => $primaryRole && $primaryRole->id === $wt->id,
                    ])->values()->all(),
                    'branches' => $e->branches->map(fn (AttendanceBranch $b) => [
                        'id' => $b->id,
                        'name' => $b->name,
                        'is_primary' => $primaryBranch && $primaryBranch->id === $b->id,
                    ])->values()->all(),
                    'games' => $e->games->pluck('game_name')->filter()->values()->all(),
                    'edit_url' => $canEditEmployees ? route('employees.edit', $e) : null,
                ],
            ];
        })->all();

        $multiRoleIds = $multiRoleEmployees->pluck('id')->values()->all();

        return view('structure.index', [
            'scope' => $scopeParam,
            'activeBranch' => $activeBranch,
            'branches' => $branches,
            'branchSummaries' => $branchSummaries,
            'officeCount' => $officeEmployees->count(),
            'totalActiveCount' => $activeEmployees->count(),
            'officeChart' => $officeChart,
            'branchChart' => $branchChart,
            'stats' => $stats,
            'employeeDetailsMap' => $employeeDetailsMap,
            'multiRoleIds' => $multiRoleIds,
        ]);
    }

    /**
     * Baş Ofis (Portal Games) dinamik sxem strukturu.
     */
    protected function buildOfficeChart(Collection $workerTypes, Collection $officeEmployees): array
    {
        $officeTypes = $workerTypes->filter(fn (WorkerType $wt) => $wt->scope === WorkerType::SCOPE_OFFICE)->values();

        $managementTypes = $officeTypes->filter(fn (WorkerType $wt) => $wt->category === WorkerType::CATEGORY_MANAGEMENT)->values();
        $departmentTypes = $officeTypes->filter(fn (WorkerType $wt) => $wt->category !== WorkerType::CATEGORY_MANAGEMENT)->values();

        $managementNodes = $managementTypes->map(function (WorkerType $wt) use ($officeEmployees) {
            return $this->makeRoleNode($wt, $this->employeesForRole($officeEmployees, $wt));
        })->values();

        $departmentNodes = $departmentTypes->map(function (WorkerType $wt) use ($officeEmployees) {
            return $this->makeRoleNode($wt, $this->employeesForRole($officeEmployees, $wt));
        })->values();

        // Ofis işçisi olub ofis vəzifəsi seçilməyənlər (heç kim gizlənməsin)
        $coveredIds = $managementNodes->merge($departmentNodes)
            ->flatMap(fn (array $node) => $node['employees']->pluck('id'))
            ->unique();

        $unassigned = $officeEmployees
            ->reject(fn (Employee $e) => $coveredIds->contains($e->id))
            ->values();

        $vacantCount = $managementNodes->where('is_vacant', true)->count()
            + $departmentNodes->where('is_vacant', true)->count();

        return [
            'management_nodes' => $managementNodes,
            'department_nodes' => $departmentNodes,
            'unassigned' => $unassigned,
            'vacant_count' => $vacantCount,
        ];
    }

    /**
     * Filial üzrə dinamik sxem strukturu (Kurator -> İdarəetmə -> Əməliyyat & Dəstək komandası).
     */
    protected function buildBranchChart(AttendanceBranch $branch, Collection $workerTypes, Collection $branchEmployees): array
    {
        $branchTypes = $workerTypes->filter(
            fn (WorkerType $wt) => in_array($wt->scope, [WorkerType::SCOPE_BRANCH, WorkerType::SCOPE_BOTH], true)
        )->values();

        $curatorType = $branchTypes->first(
            fn (WorkerType $wt) => $wt->slug === 'kurator' || mb_strtolower($wt->name) === 'kurator'
        );

        $curatorEmployees = $curatorType
            ? $this->employeesForRole($branchEmployees, $curatorType)
            : $branchEmployees->filter(fn (Employee $e) => $this->hasRoleSlug($e, 'kurator'))->values();

        $curatorNode = [
            'title' => $curatorType?->name ?? 'Kurator',
            'slug' => 'kurator',
            'requires_game' => false,
            'employees' => $curatorEmployees,
            'is_vacant' => $curatorEmployees->isEmpty(),
        ];

        // Filial İdarəetməsi (Administrator, Supervayzer, Koordinator və s. — Kurator xaric)
        $managementTypes = $branchTypes->filter(function (WorkerType $wt) use ($curatorType) {
            if ($curatorType && $wt->id === $curatorType->id) {
                return false;
            }
            return $wt->category === WorkerType::CATEGORY_MANAGEMENT;
        })->values();

        $managementNodes = $managementTypes->map(function (WorkerType $wt) use ($branchEmployees) {
            return $this->makeRoleNode($wt, $this->employeesForRole($branchEmployees, $wt));
        })->values();

        // Əməliyyat və Dəstək komandaları (Resepşn, Hostes, Operator, Aktyor/Aktrisa, Xadimə)
        $teamTypes = $branchTypes->filter(
            fn (WorkerType $wt) => $wt->category !== WorkerType::CATEGORY_MANAGEMENT
        )->values();

        $teamNodes = $teamTypes->map(function (WorkerType $wt) use ($branchEmployees) {
            return $this->makeRoleNode($wt, $this->employeesForRole($branchEmployees, $wt));
        })->filter(fn (array $node) => !$node['is_vacant'])->values();

        // Hər hansı aktiv filial işçisinin vəzifəsi yuxarıdakı heç bir kateqoriyaya düşməyibsə
        $coveredIds = collect([$curatorNode])
            ->merge($managementNodes)
            ->merge($teamNodes)
            ->flatMap(fn (array $node) => $node['employees']->pluck('id'))
            ->unique();

        $unassigned = $branchEmployees
            ->reject(fn (Employee $e) => $coveredIds->contains($e->id))
            ->values();

        // Açar vakant sayı: Kurator + Administrator
        $adminNode = $managementNodes->firstWhere('slug', 'administrator');
        $vacantCount = ($curatorNode['is_vacant'] ? 1 : 0)
            + ($adminNode && $adminNode['is_vacant'] ? 1 : 0);

        return [
            'branch' => $branch,
            'curator_node' => $curatorNode,
            'management_nodes' => $managementNodes,
            'team_nodes' => $teamNodes,
            'unassigned' => $unassigned,
            'vacant_count' => $vacantCount,
        ];
    }

    protected function employeesForRole(Collection $employees, WorkerType $workerType): Collection
    {
        return $employees->filter(function (Employee $e) use ($workerType) {
            return $e->workerTypes->contains('id', $workerType->id);
        })->sortBy([
            fn (Employee $a, Employee $b) => (int) $a->is_intern <=> (int) $b->is_intern,
            fn (Employee $a, Employee $b) => strcmp($a->full_name, $b->full_name),
        ])->values();
    }

    protected function makeRoleNode(WorkerType $wt, Collection $employees): array
    {
        $title = $wt->name;
        if (!empty($wt->female_name) && $wt->female_name !== $wt->name) {
            $title = $wt->name . ' / ' . $wt->female_name;
        }

        return [
            'id' => $wt->id,
            'title' => $title,
            'slug' => $wt->slug,
            'category' => $wt->category,
            'requires_game' => (bool) $wt->requires_game,
            'employees' => $employees,
            'is_vacant' => $employees->isEmpty(),
        ];
    }

    protected function hasRoleSlug(Employee $employee, string $slug): bool
    {
        return $employee->workerTypes->contains(
            fn (WorkerType $wt) => $wt->slug === $slug || mb_strtolower($wt->name) === $slug
        );
    }
}
