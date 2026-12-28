<?php

namespace App\Services;

use App\Models\AttendanceBranch;
use App\Models\GameErpProfile;
use App\Models\StaffingRule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class StaffingService
{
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
     * Filialın konkret tarix üçün tam ştat hesablamasını qaytarır (TT §3.1).
     * Düstur: Növbədəki aktyorlar = cədvəldəki say + işləyən ("active") oyunların extra_actors_count (+N) cəmi.
     */
    public function resolveForBranch(AttendanceBranch $branch, ?Carbon $date = null, ?int $catalogActiveGamesFallback = null): array
    {
        $profiles = GameErpProfile::where('attendance_branch_id', $branch->id)->get();

        if ($profiles->isNotEmpty()) {
            $activeProfiles = $profiles->where('status', GameErpProfile::STATUS_ACTIVE);
            $activeGamesCount = $activeProfiles->count();
            $extraActors = (int) $activeProfiles->sum('extra_actors_count');
        } else {
            // Hələ ERP profili yaradılmayıbsa, kataloq oyun sayını fallback kimi istifadə edirik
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
