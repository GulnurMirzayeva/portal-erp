<?php

namespace App\Services;

use App\Models\AttendanceBranch;
use App\Models\GameErpProfile;
use App\Models\StaffingRule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class StaffingService
{
    public function __construct(
        protected PortalWebsiteService $portalService
    ) {}

    /**
     * Standart TT §3.1 fallback cədvəli (bazada rule tapılmazsa).
     */
    private const DEFAULT_TABLE = [
        1 => ['actors' => 1, 'receptionists' => 1],
        2 => ['actors' => 1, 'receptionists' => 1],
        3 => ['actors' => 2, 'receptionists' => 1],
        4 => ['actors' => 2, 'receptionists' => 1],
        5 => ['actors' => 3, 'receptionists' => 2],
        6 => ['actors' => 3, 'receptionists' => 2],
        7 => ['actors' => 4, 'receptionists' => 2],
        8 => ['actors' => 4, 'receptionists' => 2],
    ];

    /**
     * Verilmiş oyun sayı və tarix üçün qüvvədə olan ştat qaydasını qaytarır.
     * Yalnız effective_from <= $date olan ən son versiya seçilir (keçmiş günlər dəyişmir).
     */
    public function resolveRuleForGamesCount(int $gamesCount, ?Carbon $date = null): array
    {
        if ($gamesCount <= 0) {
            return [
                'games_count' => 0,
                'base_actors' => 0,
                'receptionists_per_shift' => 0,
                'admins_per_branch' => 1,
                'effective_from' => null,
                'rule_id' => null,
            ];
        }

        $targetDate = ($date ?: Carbon::today())->toDateString();

        $rule = StaffingRule::where('games_count', $gamesCount)
            ->whereDate('effective_from', '<=', $targetDate)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        if ($rule) {
            return [
                'games_count' => $gamesCount,
                'base_actors' => (int) $rule->actors_per_shift,
                'receptionists_per_shift' => (int) $rule->receptionists_per_shift,
                'admins_per_branch' => (int) $rule->admins_per_branch,
                'effective_from' => $rule->effective_from?->toDateString(),
                'rule_id' => $rule->id,
            ];
        }

        // Fallback (1–8 oyun üçün TT §3.1 cədvəli; 9+ üçün ən son mövcud sətir və ya 8-lik cədvəl)
        $fallbackKey = min($gamesCount, 8);
        $fallback = self::DEFAULT_TABLE[$fallbackKey];

        return [
            'games_count' => $gamesCount,
            'base_actors' => $fallback['actors'],
            'receptionists_per_shift' => $fallback['receptionists'],
            'admins_per_branch' => 1,
            'effective_from' => null,
            'rule_id' => null,
        ];
    }

    /**
     * Filialın oyunlarını portal.land əlaqəli oyunlarına (game_related_games) görə fiziki otaq qruplarına bölür.
     * Eyni otağı paylaşan oyunlar 1 fiziki otaq (1 əsas oyun) kimi sayılır; qrup üzrə +N əlavə aktyor = max(+N).
     */
    public function resolveRoomSummaryForBranch(AttendanceBranch $branch, ?array $catalogGames = null): array
    {
        if ($catalogGames === null) {
            $catalogGames = $branch->portal_branch_id
                ? $this->portalService->getCatalogGames((int) $branch->portal_branch_id)
                : [];
        }

        $profiles = GameErpProfile::where('attendance_branch_id', $branch->id)
            ->get()
            ->keyBy('portal_game_id');

        $catalogById = [];
        foreach ($catalogGames as $cg) {
            $gid = (int) ($cg['id'] ?? 0);
            if ($gid > 0) {
                $catalogById[$gid] = $cg;
            }
        }

        // Filiala aid bütün oyun ID-ləri (kataloq + mövcud ERP profilləri)
        $allIds = array_values(array_unique(array_merge(
            array_keys($catalogById),
            $profiles->keys()->map(fn ($id) => (int) $id)->all()
        )));
        sort($allIds);

        if (empty($allIds)) {
            return [
                'total_games_count' => 0,
                'active_games_raw_count' => 0,
                'physical_rooms_count' => 0,
                'active_physical_rooms_count' => 0,
                'linked_games_count' => 0,
                'extra_actors_per_shift' => 0,
                'room_map' => [],
            ];
        }

        $idSet = array_flip($allIds);

        // Union-Find: eyni filialdakı əlaqəli oyunları 1 fiziki otaq qrupunda birləşdiririk
        $parent = [];
        foreach ($allIds as $id) {
            $parent[$id] = $id;
        }

        $find = function (int $x) use (&$parent, &$find): int {
            if ($parent[$x] !== $x) {
                $parent[$x] = $find($parent[$x]);
            }
            return $parent[$x];
        };

        $union = function (int $a, int $b) use (&$parent, $find): void {
            $ra = $find($a);
            $rb = $find($b);
            if ($ra !== $rb) {
                if ($ra < $rb) {
                    $parent[$rb] = $ra;
                } else {
                    $parent[$ra] = $rb;
                }
            }
        };

        foreach ($catalogById as $gid => $cg) {
            $related = $cg['related_game_ids'] ?? [];
            if (!is_array($related)) {
                continue;
            }
            foreach ($related as $relId) {
                $relId = (int) $relId;
                if ($relId > 0 && $relId !== $gid && isset($idSet[$relId])) {
                    $union($gid, $relId);
                }
            }
        }

        // Qrupları yığırıq (hər qrup = 1 fiziki kvest otağı)
        $groups = [];
        foreach ($allIds as $id) {
            $root = $find($id);
            $groups[$root][] = $id;
        }

        $activeRawCount = 0;
        $activePhysicalRooms = 0;
        $extraActorsTotal = 0;
        $roomMap = [];
        $locale = app()->getLocale();

        foreach ($groups as $root => $memberIds) {
            sort($memberIds);
            $primaryId = $memberIds[0];
            $groupSize = count($memberIds);

            $groupHasActive = false;
            $groupMaxExtra = 0;

            foreach ($memberIds as $gid) {
                $prof = $profiles->get($gid);
                $isActive = $prof ? $prof->countsForStaffing() : true;

                if ($isActive) {
                    $activeRawCount++;
                    $groupHasActive = true;
                    $extra = (int) ($prof?->extra_actors_count ?? 0);
                    if ($extra > $groupMaxExtra) {
                        $groupMaxExtra = $extra;
                    }
                }
            }

            if ($groupHasActive) {
                $activePhysicalRooms++;
                $extraActorsTotal += $groupMaxExtra;
            }

            // Hər oyun üçün UI badge məlumatı (əsas oyun vs əlaqəli oyun)
            $getName = function (int $gid) use ($catalogById, $locale): string {
                $cg = $catalogById[$gid] ?? null;
                if (!$cg) {
                    return 'Oyun #' . $gid;
                }
                return $locale === 'ru'
                    ? (string) ($cg['name_ru'] ?? $cg['name'] ?? ('Oyun #' . $gid))
                    : (string) ($cg['name_az'] ?? $cg['name'] ?? ('Oyun #' . $gid));
            };

            $primaryName = $getName($primaryId);

            foreach ($memberIds as $gid) {
                $peerNames = [];
                foreach ($memberIds as $otherId) {
                    if ($otherId !== $gid) {
                        $peerNames[] = $getName($otherId);
                    }
                }

                $roomMap[$gid] = [
                    'primary_game_id' => $primaryId,
                    'primary_game_name' => $primaryName,
                    'is_primary' => ($gid === $primaryId),
                    'is_linked' => ($groupSize > 1 && $gid !== $primaryId),
                    'group_size' => $groupSize,
                    'peer_names' => $peerNames,
                ];
            }
        }

        $totalGames = count($allIds);
        $physicalRooms = count($groups);

        return [
            'total_games_count' => $totalGames,
            'active_games_raw_count' => $activeRawCount,
            'physical_rooms_count' => $physicalRooms,
            'active_physical_rooms_count' => $activePhysicalRooms,
            'linked_games_count' => max(0, $totalGames - $physicalRooms),
            'extra_actors_per_shift' => $extraActorsTotal,
            'room_map' => $roomMap,
        ];
    }

    /**
     * Filialın konkret tarix üçün tam ştat hesablamasını qaytarır (TT §3.1).
     * Düstur: Növbədəki aktyorlar = fiziki otaq (əsas oyun) sayına uyğun cədvəl + aktiv otaq qruplarının max(+N) cəmi.
     */
    public function resolveForBranch(
        AttendanceBranch $branch,
        ?Carbon $date = null,
        ?int $catalogActiveGamesFallback = null,
        ?array $catalogGames = null
    ): array {
        $roomSummary = $this->resolveRoomSummaryForBranch($branch, $catalogGames);

        if ($roomSummary['total_games_count'] > 0) {
            $activeGamesCount = $roomSummary['active_physical_rooms_count'];
            $extraActors = $roomSummary['extra_actors_per_shift'];
        } else {
            // Həm kataloq, həm ERP profili boşdursa (offline fallback)
            $activeGamesCount = (int) ($catalogActiveGamesFallback ?? 0);
            $extraActors = 0;
        }

        $base = $this->resolveRuleForGamesCount($activeGamesCount, $date);
        $actorsPerShift = $base['base_actors'] + $extraActors;
        $receptionistsPerShift = $base['receptionists_per_shift'];
        $perShiftTotal = $actorsPerShift + $receptionistsPerShift;

        return [
            'date' => ($date ?: Carbon::today())->toDateString(),
            'active_games_count' => $activeGamesCount,
            'total_games_count' => $roomSummary['total_games_count'],
            'physical_rooms_count' => $roomSummary['physical_rooms_count'],
            'linked_games_count' => $roomSummary['linked_games_count'],
            'room_map' => $roomSummary['room_map'],
            'base_actors_per_shift' => $base['base_actors'],
            'extra_actors_per_shift' => $extraActors,
            'actors_per_shift' => $actorsPerShift,
            'receptionists_per_shift' => $receptionistsPerShift,
            'admins_per_branch' => $base['admins_per_branch'],
            'per_shift_total' => $perShiftTotal,
            'daily_total' => $perShiftTotal * 2,
            'rule_effective_from' => $base['effective_from'],
        ];
    }

    /**
     * Cari tarix üçün bütün qüvvədə olan ştat cədvəli sətirlərini (1..N) qaytarır.
     */
    public function getCurrentTable(?Carbon $date = null): Collection
    {
        $targetDate = ($date ?: Carbon::today())->toDateString();

        $allCounts = StaffingRule::whereDate('effective_from', '<=', $targetDate)
            ->select('games_count')
            ->distinct()
            ->orderBy('games_count')
            ->pluck('games_count');

        if ($allCounts->isEmpty()) {
            $allCounts = collect(range(1, 8));
        }

        return $allCounts->map(function ($count) use ($date) {
            $r = $this->resolveRuleForGamesCount((int) $count, $date);
            $r['daily_total'] = ($r['base_actors'] + $r['receptionists_per_shift']) * 2;
            return $r;
        });
    }
}
