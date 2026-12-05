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
        $allActiveBranches = AttendanceBranch::where('is_active', true)
            ->orderBy('name')
            ->get();

        // "Ofis" / "Baş Ofis" filialı varsa Baş Ofis hissəsinə birləşdirilir (dublikat olmasın)
        $officeBranches = $allActiveBranches->filter(fn (AttendanceBranch $b) => $this->isOfficeBranch($b))->values();
        $officeBranchIds = $officeBranches->pluck('id')->all();

        $branches = $allActiveBranches
            ->reject(fn (AttendanceBranch $b) => in_array($b->id, $officeBranchIds, true))
            ->values();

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

        // Ofis işçiləri: filialsız olanlar, "Ofis" filialına bağlı olanlar və ya ofis vəzifəsi olanlar
        $officeEmployees = $activeEmployees->filter(function (Employee $emp) use ($officeBranchIds) {
            if ($emp->branches->isEmpty()) {
                return true;
            }
            if (!empty($officeBranchIds) && $emp->branches->contains(fn ($b) => in_array($b->id, $officeBranchIds, true))) {
                return true;
            }
            return $emp->workerTypes->contains(fn (WorkerType $wt) => $wt->scope === WorkerType::SCOPE_OFFICE);
        })->values();

        // Fiziki filiallar üzrə aktiv işçilər və xülasə kartları
        $branchEmployeesMap = [];
        $branchSummaries = collect();
        foreach ($branches as $branch) {
            $emps = $activeEmployees
                ->filter(fn (Employee $e) => $e->branches->contains('id', $branch->id))
                ->values();
            $branchEmployeesMap[$branch->id] = $emps;

            $curators = $emps->filter(fn (Employee $e) => $this->hasRoleSlug($e, 'kurator'))->values();
            $admins = $emps->filter(fn (Employee $e) => $this->hasRoleSlug($e, 'administrator'))->values();
            $activeRoleCount = $emps->flatMap->workerTypes->pluck('id')->unique()->count();

            $branchSummaries->push([
                'branch' => $branch,
                'count' => $emps->count(),
                'intern_count' => $emps->where('is_intern', true)->count(),
                'role_count' => $activeRoleCount,
                'curators' => $curators,
                'admins' => $admins,
            ]);
        }

        // Dinamik iyerarxik sxemlər (yalnız işçisi olan vəzifələr)
        $officeChart = $this->buildOfficeChart($officeEmployees);
        $branchChart = $activeBranch
            ? $this->buildBranchChart($activeBranch, $branchEmployeesMap[$activeBranch->id] ?? collect())
            : null;

        // Cari scope üzrə statistikalar
        $scopedEmployees = match (true) {
            $scopeParam === 'office' => $officeEmployees,
            $activeBranch !== null => $branchEmployeesMap[$activeBranch->id] ?? collect(),
            default => $activeEmployees,
        };

        $multiRoleEmployees = $scopedEmployees->filter(function (Employee $e) {
            return $e->workerTypes->count() > 1 || $e->branches->count() > 1;
        })->values();

        $activeRoleCountInScope = $scopedEmployees
            ->flatMap->workerTypes
            ->pluck('id')
            ->unique()
            ->count();

        $stats = [
            'people' => $scopedEmployees->count(),
            'people_caption' => match (true) {
                $scopeParam === 'office' => 'baş ofis üzrə aktiv işçi',
                $activeBranch !== null => 'filial üzrə aktiv işçi',
                default => 'bütün qrup üzrə unikal aktiv işçi',
            },
            'second_label' => $activeBranch ? 'Aktiv vəzifə' : 'Aktiv filial',
            'second_value' => $activeBranch ? $activeRoleCountInScope : $branches->count(),
            'second_caption' => $activeBranch ? 'filialda mövcud vəzifə' : 'fəaliyyət göstərən filial',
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
                    'show_url' => route('employees.show', $e),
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
     * Baş Ofis (Portal Games) dinamik iyerarxik sxemi:
     * 1) Direktorlar
     * 2) Direktor Müavini
     * 3) Digər aktiv vəzifələr (köməkçi/müavinlər birbaşa tabe olduqları rəhbər kartının altında)
     * Boş (işçisiz) vəzifələr ümumiyyətlə göstərilmir.
     */
    protected function buildOfficeChart(Collection $officeEmployees): array
    {
        $populatedNodes = $this->collectPopulatedRoleNodes($officeEmployees);

        $directorNodes = [];
        $deputyDirectorNodes = [];
        $otherNodes = [];

        foreach ($populatedNodes as $node) {
            if ($this->isDeputyDirectorRole($node['name'], $node['slug'])) {
                $deputyDirectorNodes[] = $node;
            } elseif ($this->isDirectorRole($node['name'], $node['slug'])) {
                $directorNodes[] = $node;
            } else {
                $otherNodes[] = $node;
            }
        }

        // Digər vəzifələr içində köməkçi / müavinləri birbaşa öz rəhbər vəzifəsinin altına bağla
        // Məs: Mühasib -> Mühasib köməkçisi, HR -> HR köməkçisi
        $departmentTree = $this->nestSubordinateNodes($otherNodes);

        // Direktor köməkçisi varsa, Direktorun altına bağla (Direktor yoxdursa departament sırasına qalsın)
        if (!empty($directorNodes)) {
            $remainingDepartments = [];
            foreach ($departmentTree as $node) {
                if ($this->isDirectorAssistantRole($node['name'], $node['slug'])) {
                    $directorNodes[0]['children'][] = $node;
                } else {
                    $remainingDepartments[] = $node;
                }
            }
            $departmentTree = $remainingDepartments;
        }

        $unassigned = $officeEmployees
            ->filter(fn (Employee $e) => $e->workerTypes->isEmpty())
            ->values();

        return [
            'directors' => $directorNodes,
            'deputy_directors' => $deputyDirectorNodes,
            'departments' => $departmentTree,
            'unassigned' => $unassigned,
        ];
    }

    /**
     * Filial üzrə dinamik iyerarxik sxem:
     * 1) Kurator (varsa)
     * 2) Administrator (varsa)
     * 3) Digər aktiv filial vəzifələri (köməkçi/müavinlər tabe olduqları kartın altında)
     */
    protected function buildBranchChart(AttendanceBranch $branch, Collection $branchEmployees): array
    {
        $populatedNodes = $this->collectPopulatedRoleNodes($branchEmployees);

        $curatorNodes = [];
        $adminNodes = [];
        $teamNodes = [];

        foreach ($populatedNodes as $node) {
            $norm = $this->normalizeText($node['name'] . ' ' . $node['slug']);
            if ($node['slug'] === 'kurator' || str_contains($norm, 'kurator')) {
                if ($this->extractSubordinateParentBase($node['name']) !== null) {
                    $teamNodes[] = $node;
                } else {
                    $curatorNodes[] = $node;
                }
            } elseif ($node['slug'] === 'administrator' || $this->normalizeText($node['name']) === 'administrator') {
                $adminNodes[] = $node;
            } else {
                $teamNodes[] = $node;
            }
        }

        // Köməkçi/müavinləri tabe olduqları vəzifənin altına yerləşdir
        $allTeamCandidates = $teamNodes;
        $remainingAfterTopMatch = [];
        foreach ($allTeamCandidates as $node) {
            $base = $this->extractSubordinateParentBase($node['name']);
            if ($base !== null && !empty($curatorNodes) && $this->matchesParentRole($base, $curatorNodes[0]['name'])) {
                $curatorNodes[0]['children'][] = $node;
            } elseif ($base !== null && !empty($adminNodes) && $this->matchesParentRole($base, $adminNodes[0]['name'])) {
                $adminNodes[0]['children'][] = $node;
            } else {
                $remainingAfterTopMatch[] = $node;
            }
        }

        $nestedTeams = $this->nestSubordinateNodes($remainingAfterTopMatch);

        $unassigned = $branchEmployees
            ->filter(fn (Employee $e) => $e->workerTypes->isEmpty())
            ->values();

        return [
            'branch' => $branch,
            'curators' => $curatorNodes,
            'admins' => $adminNodes,
            'teams' => $nestedTeams,
            'unassigned' => $unassigned,
        ];
    }

    /**
     * Verilmiş aktiv işçilərin sahib olduğu vəzifələri toplayır (yalnız ≥ 1 işçisi olanlar).
     */
    protected function collectPopulatedRoleNodes(Collection $employees): array
    {
        $roleMap = [];

        foreach ($employees as $emp) {
            foreach ($emp->workerTypes as $wt) {
                if (!$wt->is_active) {
                    continue;
                }
                if (!isset($roleMap[$wt->id])) {
                    $title = $wt->name;
                    if (!empty($wt->female_name) && $wt->female_name !== $wt->name) {
                        $title = $wt->name . ' / ' . $wt->female_name;
                    }
                    $roleMap[$wt->id] = [
                        'id' => $wt->id,
                        'worker_type' => $wt,
                        'name' => $wt->name,
                        'title' => $title,
                        'slug' => $wt->slug,
                        'category' => $wt->category,
                        'sort_order' => (int) $wt->tabel_sort_order,
                        'requires_game' => (bool) $wt->requires_game,
                        'employees' => collect(),
                        'children' => [],
                    ];
                }
                $roleMap[$wt->id]['employees']->push($emp);
            }
        }

        // Hər vəzifə daxilində işçiləri sırala (daimi əvvəl, sonra stajor; ad üzrə)
        foreach ($roleMap as &$node) {
            $node['employees'] = $node['employees']
                ->unique('id')
                ->sortBy([
                    fn (Employee $a, Employee $b) => (int) $a->is_intern <=> (int) $b->is_intern,
                    fn (Employee $a, Employee $b) => strcmp($a->full_name, $b->full_name),
                ])
                ->values();
        }
        unset($node);

        usort($roleMap, function (array $a, array $b) {
            return [$a['sort_order'], $a['name']] <=> [$b['sort_order'], $b['name']];
        });

        return array_values($roleMap);
    }

    /**
     * "X köməkçisi" / "X müavini" / "X asistenti" vəzifələrini avtomatik olaraq "X" kartının altına bağlayır.
     */
    protected function nestSubordinateNodes(array $nodes): array
    {
        $byId = [];
        foreach ($nodes as $node) {
            $byId[$node['id']] = $node;
        }

        $attachedIds = [];

        foreach ($nodes as $child) {
            $base = $this->extractSubordinateParentBase($child['name']);
            if ($base === null) {
                continue;
            }

            foreach ($byId as $parentId => $parent) {
                if ($parentId === $child['id']) {
                    continue;
                }
                // Başqa bir köməkçiyə deyil, əsas vəzifəyə bağla
                if ($this->extractSubordinateParentBase($parent['name']) !== null) {
                    continue;
                }
                if ($this->matchesParentRole($base, $parent['name'])) {
                    $byId[$parentId]['children'][] = $child;
                    $attachedIds[$child['id']] = true;
                    break;
                }
            }
        }

        $roots = [];
        foreach ($byId as $id => $node) {
            if (!isset($attachedIds[$id])) {
                $roots[] = $node;
            }
        }

        return $roots;
    }

    /**
     * Vəzifə adı "... köməkçisi", "... müavini" və ya "... asistenti" formadadırsa, əsas vəzifə kökünü qaytarır.
     */
    protected function extractSubordinateParentBase(string $roleName): ?string
    {
        $norm = $this->normalizeText($roleName);
        if (preg_match('/^(.+?)\s+(komekcisi|komekci|muavini|muavin|asistenti|asistent|assistant)$/u', $norm, $m)) {
            return trim($m[1]);
        }

        return null;
    }

    /**
     * Çıxarılan kök adın (məs. "muhasib" və ya "muhasibin") ana vəzifə adına ("muhasib") uyğunluğunu yoxlayır.
     */
    protected function matchesParentRole(string $subBase, string $parentName): bool
    {
        $parentNorm = $this->normalizeText($parentName);
        if ($subBase === $parentNorm) {
            return true;
        }

        // Azərbaycan dilində yiyəlik hal şəkilçilərini çıxar (məs: "muhasibin" -> "muhasib", "direktorun" -> "direktor")
        $stripped = preg_replace('/(nin|nun|in|un)$/u', '', $subBase);
        if ($stripped !== '' && $stripped === $parentNorm) {
            return true;
        }

        return false;
    }

    protected function isDirectorRole(string $name, string $slug): bool
    {
        if ($this->isDeputyDirectorRole($name, $slug) || $this->isDirectorAssistantRole($name, $slug)) {
            return false;
        }

        $norm = $this->normalizeText($name . ' ' . $slug);
        return (bool) preg_match('/\b(direktor|direktorlar|director|tesisc|sedr)\b/u', $norm);
    }

    protected function isDeputyDirectorRole(string $name, string $slug): bool
    {
        $norm = $this->normalizeText($name . ' ' . $slug);
        return (str_contains($norm, 'direktor') || str_contains($norm, 'director'))
            && str_contains($norm, 'muavin');
    }

    protected function isDirectorAssistantRole(string $name, string $slug): bool
    {
        $norm = $this->normalizeText($name . ' ' . $slug);
        return (str_contains($norm, 'direktor') || str_contains($norm, 'director'))
            && (str_contains($norm, 'komekci') || str_contains($norm, 'asistent'));
    }

    protected function isOfficeBranch(AttendanceBranch $branch): bool
    {
        $name = $this->normalizeText($branch->name);
        $slug = $this->normalizeText($branch->slug ?? '');

        return in_array($name, ['ofis', 'bas ofis', 'office', 'head office'], true)
            || in_array($slug, ['ofis', 'bas-ofis', 'bas ofis', 'office'], true);
    }

    protected function hasRoleSlug(Employee $employee, string $slug): bool
    {
        return $employee->workerTypes->contains(
            fn (WorkerType $wt) => $wt->slug === $slug || $this->normalizeText($wt->name) === $slug
        );
    }

    protected function normalizeText(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $map = [
            'ə' => 'e', 'ı' => 'i', 'ö' => 'o', 'ü' => 'u',
            'ğ' => 'g', 'ş' => 's', 'ç' => 'c', 'İ' => 'i',
            '-' => ' ', '_' => ' ',
        ];
        $value = strtr($value, $map);
        return trim(preg_replace('/\s+/', ' ', $value));
    }
}
