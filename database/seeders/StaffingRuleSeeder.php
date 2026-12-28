<?php

namespace Database\Seeders;

use App\Models\StaffingRule;
use Illuminate\Database\Seeder;

class StaffingRuleSeeder extends Seeder
{
    /**
     * TT §3.1 — 1–8 oyun üçün standart ştat cədvəli (bir növbə üçün).
     */
    public function run(): void
    {
        $defaults = [
            ['games_count' => 1, 'actors_per_shift' => 1, 'receptionists_per_shift' => 1],
            ['games_count' => 2, 'actors_per_shift' => 1, 'receptionists_per_shift' => 1],
            ['games_count' => 3, 'actors_per_shift' => 2, 'receptionists_per_shift' => 1],
            ['games_count' => 4, 'actors_per_shift' => 2, 'receptionists_per_shift' => 1],
            ['games_count' => 5, 'actors_per_shift' => 3, 'receptionists_per_shift' => 2],
            ['games_count' => 6, 'actors_per_shift' => 3, 'receptionists_per_shift' => 2],
            ['games_count' => 7, 'actors_per_shift' => 4, 'receptionists_per_shift' => 2],
            ['games_count' => 8, 'actors_per_shift' => 4, 'receptionists_per_shift' => 2],
        ];

        foreach ($defaults as $row) {
            StaffingRule::firstOrCreate(
                [
                    'games_count' => $row['games_count'],
                    'effective_from' => '2020-01-01',
                ],
                [
                    'actors_per_shift' => $row['actors_per_shift'],
                    'receptionists_per_shift' => $row['receptionists_per_shift'],
                    'admins_per_branch' => 1,
                    'note' => 'TT §3.1 standart ştat cədvəli',
                ]
            );
        }
    }
}
