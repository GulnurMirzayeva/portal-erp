<?php

namespace App\Http\Controllers;

use App\Models\AttendanceBranch;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\GameErpProfile;
use App\Models\User;
use App\Services\BranchStructureService;
use App\Services\PortalWebsiteService;
use App\Services\StaffingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BranchPortalController extends Controller
{
    public function __construct(
        protected PortalWebsiteService $portalService,
        protected StaffingService $staffingService,
        protected BranchStructureService $structureService
    ) {}

    /**
     * TT §2.1 — Əsas ekran: Filial kartları (foto, brend, ünvan, oyun sayı, canlı növbə indikatoru).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $brand = (string) $request->query('brand', 'all');

        $query = AttendanceBranch::with(['hrUser', 'curator', 'branchAdmin'])
            ->accessibleBy($user)
            ->where('is_active', true)
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if (in_array($brand, AttendanceBranch::BRANDS, true)) {
            $query->where('brand', $brand);
        }

        $branches = $query->get();

        // Portal.land oyun saylarını bir sorğuda yığırıq (offline olduqda 0 fallback)
        $portalGamesByBranch = $this->fetchGamesCountMap();

        $today = Carbon::today()->toDateString();
        $todayCheckIns = AttendanceLog::whereDate('date', $today)
            ->where('type', 'check_in')
            ->where('status', 'success')
            ->selectRaw('branch_id, COUNT(DISTINCT worker_id) as checked_in_count')
            ->groupBy('branch_id')
            ->pluck('checked_in_count', 'branch_id')
            ->toArray();

        $cards = $branches->map(function (AttendanceBranch $branch) use ($portalGamesByBranch, $todayCheckIns) {
            $catalogGamesCount = (int) ($portalGamesByBranch[$branch->portal_branch_id] ?? 0);
            $staffing = $this->staffingService->resolveForBranch($branch, Carbon::today(), $catalogGamesCount);
            $gamesCount = $staffing['active_games_count'];
            $requiredPerShift = $staffing['per_shift_total'];
            $checkedInCount = (int) ($todayCheckIns[$branch->id] ?? 0);

            // TT §2.1 indikator: Yaşıl (tam), Sarı (çatışmır), Qırmızı (heç kim yoxdur / aktyorsuz-resepşnsız)
            if ($requiredPerShift === 0 || $checkedInCount >= $requiredPerShift) {
                $indicator = 'green';
                $indicatorLabel = 'Ştat tamdır';
            } elseif ($checkedInCount > 0) {
                $indicator = 'yellow';
                $indicatorLabel = 'İşçi çatışmır';
            } else {
                $indicator = 'red';
                $indicatorLabel = 'Növbə açıq deyil';
            }

            return [
                'branch' => $branch,
                'games_count' => $gamesCount,
                'total_games_count' => (int) ($staffing['total_games_count'] ?? $gamesCount),
                'linked_games_count' => (int) ($staffing['linked_games_count'] ?? 0),
                'checked_in_count' => $checkedInCount,
                'required_count' => $requiredPerShift,
                'indicator' => $indicator,
                'indicator_label' => $indicatorLabel,
            ];
        });

        return view('branches.index', [
            'cards' => $cards,
            'search' => $search,
            'brand' => $brand,
            'canManageBranches' => $user->can('branches.manage'),
        ]);
    }

    /**
     * TT §2.2 — Filial səhifəsi: Pasport + rola görə 6 tab (Oyunlar, Struktur, Qrafik, Tabel, Əməkhaqqı, Ərizələr).
     */
    public function show(Request $request, AttendanceBranch $branch): View
    {
        $user = $request->user();
        $branch->load(['hrUser', 'curator', 'branchAdmin']);

        $visibleTabs = $this->resolveVisibleTabs($user);
        $activeTab = (string) $request->query('tab', array_key_first($visibleTabs) ?? 'games');

        if (!array_key_exists($activeTab, $visibleTabs)) {
            $activeTab = array_key_first($visibleTabs) ?? 'games';
        }

        $canManagePassport = $user->can('branches.manage');

        $hrUsers = $canManagePassport
            ? User::where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();
        $employees = $canManagePassport
            ? Employee::where('status', Employee::STATUS_ACTIVE)->orderBy('full_name')->get(['id', 'full_name'])
            : collect();

        $gamesList = collect();
        $roomSummary = null;
        if ($activeTab === 'games') {
            $catalogGames = $branch->portal_branch_id
                ? $this->portalService->getCatalogGames((int) $branch->portal_branch_id)
                : [];
            $roomSummary = $this->staffingService->resolveRoomSummaryForBranch($branch, $catalogGames);

            $profiles = GameErpProfile::with(['maintenanceLogs.reportedBy', 'maintenanceLogs.resolvedBy'])
                ->where('attendance_branch_id', $branch->id)
                ->get()
                ->keyBy('portal_game_id');

            $seenIds = [];
            foreach ($catalogGames as $cg) {
                $gid = (int) ($cg['id'] ?? 0);
                if (!$gid) {
                    continue;
                }
                $seenIds[] = $gid;
                $gamesList->push([
                    'portal_game_id' => $gid,
                    'catalog' => $cg,
                    'profile' => $profiles->get($gid),
                ]);
            }

            // Kataloq offline olarsa belə mövcud ERP profilləri görünsün
            foreach ($profiles as $gid => $profile) {
                if (!in_array((int) $gid, $seenIds, true)) {
                    $gamesList->push([
                        'portal_game_id' => (int) $gid,
                        'catalog' => ['id' => (int) $gid, 'name' => 'Oyun #' . $gid],
                        'profile' => $profile,
                    ]);
                }
            }
        }

        $structureData = null;
        $selectedDate = (string) $request->query('date', Carbon::today()->toDateString());
        if ($activeTab === 'structure') {
            try {
                $parsedDate = Carbon::parse($selectedDate);
            } catch (\Throwable) {
                $parsedDate = Carbon::today();
                $selectedDate = $parsedDate->toDateString();
            }

            $catalogGamesCount = 0;
            if ($branch->portal_branch_id) {
                $catalogGamesCount = count($this->portalService->getCatalogGames((int) $branch->portal_branch_id));
            }
            $structureData = $this->structureService->build($branch, $parsedDate, $catalogGamesCount);
        }

        $scheduleData = null;
        if ($activeTab === 'schedule') {
            $scheduleData = $this->buildScheduleData($branch, $request);
        }

        return view('branches.show', [
            'branch' => $branch,
            'visibleTabs' => $visibleTabs,
            'activeTab' => $activeTab,
            'canManagePassport' => $canManagePassport,
            'canManageGames' => $user->can('games.manage'),
            'canLogMaintenance' => $user->can('games.maintenance'),
            'canEditSchedule' => $user->can('schedule.edit') || $user->hasAnyRole(['Admin', 'Owner', 'Director', 'Curator', 'BranchAdmin']),
            'gamesList' => $gamesList,
            'roomSummary' => $roomSummary,
            'structureData' => $structureData,
            'scheduleData' => $scheduleData,
            'selectedDate' => $selectedDate,
            'hrUsers' => $hrUsers,
            'employees' => $employees,
        ]);
    }

    private function buildScheduleData(AttendanceBranch $branch, Request $request): array
    {
        $mode = $request->query('mode', 'week') === 'month' ? 'month' : 'week';

        try {
            $anchor = $request->filled('start')
                ? Carbon::parse((string) $request->query('start'))
                : Carbon::today();
        } catch (\Throwable) {
            $anchor = Carbon::today();
        }

        if ($mode === 'month') {
            $start = $anchor->copy()->startOfMonth();
            $end = $anchor->copy()->endOfMonth();
            $prevStart = $start->copy()->subMonth()->toDateString();
            $nextStart = $start->copy()->addMonth()->toDateString();
            $rangeLabel = $start->translatedFormat('F Y');
        } else {
            $start = $anchor->copy()->startOfWeek(Carbon::MONDAY);
            $end = $start->copy()->addDays(6);
            $prevStart = $start->copy()->subWeek()->toDateString();
            $nextStart = $start->copy()->addWeek()->toDateString();
            $rangeLabel = $start->format('d.m.Y') . ' – ' . $end->format('d.m.Y');
        }

        // Bayram günlərini xəritələyirik
        $holidayMap = [];
        try {
            foreach ($this->portalService->getHolidays((int) $start->year) as $h) {
                if (empty($h['start_date'])) {
                    continue;
                }
                $hs = Carbon::parse($h['start_date']);
                $he = !empty($h['end_date']) ? Carbon::parse($h['end_date']) : $hs->copy();
                for ($c = $hs->copy(); $c->lte($he); $c->addDay()) {
                    $holidayMap[$c->toDateString()] = $h['name_az'] ?? $h['name'] ?? 'Bayram';
                }
            }
        } catch (\Throwable) {
            // ignore
        }

        $dowShort = [1 => 'B.e', 2 => 'Ç.a', 3 => 'Ç', 4 => 'C.a', 5 => 'C', 6 => 'Ş', 7 => 'B'];
        $days = [];
        $todayStr = Carbon::today()->toDateString();
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $ds = $d->toDateString();
            $days[] = [
                'date' => $ds,
                'day_num' => $d->format('d'),
                'dow' => $dowShort[$d->dayOfWeekIso] ?? $d->format('D'),
                'label' => $d->format('d.m.Y') . ' (' . ($dowShort[$d->dayOfWeekIso] ?? '') . ')',
                'is_weekend' => $d->isWeekend(),
                'is_holiday' => isset($holidayMap[$ds]),
                'holiday_name' => $holidayMap[$ds] ?? null,
                'is_today' => $ds === $todayStr,
            ];
        }

        // Filialın aktiv əməkdaşları
        $branchEmployees = Employee::with('workerTypes')
            ->whereHas('branches', fn ($q) => $q->where('attendance_branches.id', $branch->id))
            ->whereNotIn('status', [Employee::STATUS_DISMISSED, Employee::STATUS_INACTIVE])
            ->orderBy('full_name')
            ->get();
        $branchEmpIds = $branchEmployees->pluck('id')->all();

        // Həmin tarix aralığında bu filialın bütün qrafik qeydləri (əvəzedicilər daxil)
        $schedules = EmployeeSchedule::with('employee.workerTypes')
            ->where('attendance_branch_id', $branch->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $cellsByEmp = [];
        $externalEmployees = collect();
        foreach ($schedules as $s) {
            $dateKey = $s->date instanceof Carbon ? $s->date->toDateString() : substr((string) $s->date, 0, 10);
            $cellsByEmp[$s->employee_id][$dateKey] = $s;

            if (!in_array((int) $s->employee_id, $branchEmpIds, true) && $s->employee && !$externalEmployees->contains('id', $s->employee_id)) {
                $externalEmployees->push($s->employee);
            }
        }

        $detectSlot = function (Employee $emp): string {
            $primary = $emp->resolvedPrimaryRole();
            $slug = mb_strtolower((string) ($primary?->slug ?? ''));
            $name = mb_strtolower((string) ($primary?->name ?? ''));
            return ($primary?->sale_slot_key === 'receptionists' || str_contains($slug, 'resep') || str_contains($name, 'resep'))
                ? EmployeeSchedule::ROLE_RECEPTION
                : EmployeeSchedule::ROLE_ACTOR;
        };

        $rows = [];
        foreach ($branchEmployees as $emp) {
            $rows[] = [
                'employee' => $emp,
                'is_external' => false,
                'default_role_slot' => $detectSlot($emp),
                'cells' => $cellsByEmp[$emp->id] ?? [],
            ];
        }
        foreach ($externalEmployees as $emp) {
            $rows[] = [
                'employee' => $emp,
                'is_external' => true,
                'default_role_slot' => $detectSlot($emp),
                'cells' => $cellsByEmp[$emp->id] ?? [],
            ];
        }

        // Başqa filiallardan əvəzedici namizədlər
        $substituteCandidates = Employee::whereNotIn('status', [Employee::STATUS_DISMISSED, Employee::STATUS_INACTIVE])
            ->whereNotIn('id', $branchEmpIds)
            ->orderBy('full_name')
            ->get(['id', 'full_name']);

        return [
            'mode' => $mode,
            'start_date' => $start->toDateString(),
            'prev_start' => $prevStart,
            'next_start' => $nextStart,
            'range_label' => $rangeLabel,
            'days' => $days,
            'rows' => $rows,
            'substitute_candidates' => $substituteCandidates,
        ];
    }

    /**
     * Filial pasport məlumatlarının yenilənməsi (brend, ünvan, sahə, açılış tarixi, növbə sərhədi, məsul şəxslər).
     */
    public function updatePassport(Request $request, AttendanceBranch $branch): RedirectResponse
    {
        $user = $request->user();
        if (!$user->can('branches.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'brand' => 'required|in:' . implode(',', AttendanceBranch::BRANDS),
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:50',
            'map_url' => 'nullable|string|max:500',
            'area_sqm' => 'nullable|numeric|min:0|max:99999',
            'opened_at' => 'nullable|date',
            'status' => 'required|in:' . implode(',', AttendanceBranch::STATUSES),
            'shift_boundary_time' => 'required|date_format:H:i',
            'work_time_weekdays_start' => 'nullable|date_format:H:i',
            'work_time_weekdays_end' => 'nullable|date_format:H:i',
            'work_time_weekend_start' => 'nullable|date_format:H:i',
            'work_time_weekend_end' => 'nullable|date_format:H:i',
            'hr_user_id' => 'nullable|exists:users,id',
            'curator_employee_id' => 'nullable|exists:employees,id',
            'admin_employee_id' => 'nullable|exists:employees,id',
        ]);

        $branch->update($validated);

        return redirect()
            ->route('branches.show', ['branch' => $branch->id, 'tab' => $request->input('tab', 'games')])
            ->with('success', 'Filial pasportu uğurla yeniləndi.');
    }

    /**
     * portal.land API-dən filialları sinxronlaşdırır.
     */
    public function syncFromPortal(Request $request): RedirectResponse
    {
        if (!$request->user()->can('branches.manage')) {
            abort(403);
        }

        $portalBranches = $this->portalService->getBranches();
        $synced = 0;

        foreach ($portalBranches as $pb) {
            if (empty($pb['id'])) {
                continue;
            }

            $existing = AttendanceBranch::where('portal_branch_id', (int) $pb['id'])->first();
            $payload = [
                'name' => $pb['name_az'] ?? $pb['name'] ?? ('Filial #' . $pb['id']),
                'slug' => $pb['slug'] ?? Str::slug($pb['name'] ?? ('filial-' . $pb['id'])),
                'cover_image' => $pb['cover_image_url'] ?? $pb['cover_image'] ?? $existing?->cover_image,
                'address' => $pb['address_az'] ?? $existing?->address,
                'phone' => $pb['phone_number'] ?? $existing?->phone,
                'map_url' => $pb['map'] ?? $existing?->map_url,
                'work_time_weekdays_start' => $pb['work_time_weekdays_start'] ?? $existing?->work_time_weekdays_start,
                'work_time_weekdays_end' => $pb['work_time_weekdays_end'] ?? $existing?->work_time_weekdays_end,
                'work_time_weekend_start' => $pb['work_time_weekend_start'] ?? $existing?->work_time_weekend_start,
                'work_time_weekend_end' => $pb['work_time_weekend_end'] ?? $existing?->work_time_weekend_end,
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                AttendanceBranch::create(array_merge($payload, [
                    'portal_branch_id' => (int) $pb['id'],
                    'qr_token' => AttendanceBranch::generateUniqueToken(),
                    'is_active' => (bool) ($pb['is_open'] ?? true),
                    'brand' => AttendanceBranch::BRAND_PORTAL_GAMES,
                    'status' => 'active',
                    'shift_boundary_time' => '17:00',
                ]));
            }
            $synced++;
        }

        return redirect()
            ->route('branches.index')
            ->with('success', "{$synced} filial portal.land kataloqundan sinxronlaşdırıldı.");
    }

    /**
     * TT §2.2 — Rola görə görünən filial tab-ları.
     */
    public function resolveVisibleTabs(User $user): array
    {
        $tabs = [];

        if ($user->can('games.view') || $user->hasAnyRole(['Admin', 'Owner', 'Director', 'Curator', 'BranchAdmin', 'Technician'])) {
            $tabs['games'] = __('erp.branch_tabs.games');
        }
        if ($user->can('structure.view') || $user->hasAnyRole(['Admin', 'Owner', 'Director', 'HR', 'Curator', 'BranchAdmin'])) {
            $tabs['structure'] = __('erp.branch_tabs.structure');
        }
        if ($user->can('schedule.view') || $user->hasAnyRole(['Admin', 'Owner', 'Director', 'HR', 'Curator', 'BranchAdmin'])) {
            $tabs['schedule'] = __('erp.branch_tabs.schedule');
        }
        if ($user->can('tabel.view') || $user->hasAnyRole(['Admin', 'Owner', 'Director', 'HR', 'Curator', 'BranchAdmin', 'Accountant'])) {
            $tabs['tabel'] = __('erp.branch_tabs.tabel');
        }
        // Filial admini və Texnik başqalarının əməkhaqqısını görmür!
        if ($user->canViewOthersPayroll()) {
            $tabs['payroll'] = __('erp.branch_tabs.payroll');
        }
        if ($user->can('hr-documents.view') || $user->can('vacations.request') || $user->hasAnyRole(['Admin', 'Owner', 'Director', 'HR', 'Curator', 'BranchAdmin'])) {
            $tabs['requests'] = __('erp.branch_tabs.requests');
        }

        return $tabs;
    }

    private function fetchGamesCountMap(): array
    {
        try {
            $games = $this->portalService->getAllGames();
            $counts = [];
            foreach ($games as $g) {
                $bId = $g['branch_id'] ?? null;
                if ($bId) {
                    $counts[(int) $bId] = ($counts[(int) $bId] ?? 0) + 1;
                }
            }
            return $counts;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * TT §3.1 ştat cədvəli üzrə 1 növbə üçün minimal ştat sayı (Addım 1.7-də StaffingRuleService-ə bağlanacaq).
     */
    private function estimateShiftStaffCount(int $gamesCount): int
    {
        return match (true) {
            $gamesCount <= 0 => 0,
            $gamesCount <= 2 => 2, // 1 aktyor + 1 resepşn
            $gamesCount <= 4 => 3, // 2 aktyor + 1 resepşn
            $gamesCount <= 6 => 5, // 3 aktyor + 2 resepşn
            default => 6,          // 4 aktyor + 2 resepşn
        };
    }
}
