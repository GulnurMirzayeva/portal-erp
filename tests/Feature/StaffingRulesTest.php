<?php

namespace Tests\Feature;

use App\Models\AttendanceBranch;
use App\Models\GameErpProfile;
use App\Models\StaffingRule;
use App\Models\User;
use App\Services\StaffingService;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StaffingRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffingRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);
        $this->seed(StaffingRuleSeeder::class);
    }

    public function test_one_game_branch_requires_1_actor_and_1_receptionist_per_shift(): void
    {
        $branch = AttendanceBranch::create([
            'name' => 'Test 1 Oyun',
            'slug' => 'test-1-oyun',
            'qr_token' => AttendanceBranch::generateUniqueToken(),
            'is_active' => true,
        ]);

        GameErpProfile::create([
            'portal_game_id' => 1,
            'attendance_branch_id' => $branch->id,
            'status' => GameErpProfile::STATUS_ACTIVE,
            'extra_actors_count' => 0,
        ]);

        $res = app(StaffingService::class)->resolveForBranch($branch);

        $this->assertEquals(1, $res['active_games_count']);
        $this->assertEquals(1, $res['actors_per_shift']);
        $this->assertEquals(1, $res['receptionists_per_shift']);
        $this->assertEquals(4, $res['daily_total']);
    }

    public function test_five_active_games_with_plus_one_extra_actor_equals_4_actors_and_2_receptionists(): void
    {
        $branch = AttendanceBranch::create([
            'name' => 'Test 5 Oyun',
            'slug' => 'test-5-oyun',
            'qr_token' => AttendanceBranch::generateUniqueToken(),
            'is_active' => true,
        ]);

        // 5 aktiv oyun (1-də +1 əlavə aktyor) + 1 təmirdə olan oyun (sayılmamalıdır!)
        for ($i = 1; $i <= 5; $i++) {
            GameErpProfile::create([
                'portal_game_id' => 100 + $i,
                'attendance_branch_id' => $branch->id,
                'status' => GameErpProfile::STATUS_ACTIVE,
                'extra_actors_count' => $i === 1 ? 1 : 0,
            ]);
        }

        GameErpProfile::create([
            'portal_game_id' => 199,
            'attendance_branch_id' => $branch->id,
            'status' => GameErpProfile::STATUS_REPAIR,
            'extra_actors_count' => 2, // Təmirdə olduğu üçün sayılmır!
        ]);

        $res = app(StaffingService::class)->resolveForBranch($branch);

        // TT §6.3 Qəbul testi #2: 5 oyun -> 3 aktyor + 2 resepşn; +1 əlavə aktyor -> 4 aktyor!
        $this->assertEquals(5, $res['active_games_count']);
        $this->assertEquals(3, $res['base_actors_per_shift']);
        $this->assertEquals(1, $res['extra_actors_per_shift']);
        $this->assertEquals(4, $res['actors_per_shift']);
        $this->assertEquals(2, $res['receptionists_per_shift']);
        $this->assertEquals(12, $res['daily_total']);
    }

    public function test_new_staffing_version_applies_from_effective_date_without_changing_past_days(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('Owner');

        // 2027-01-01-dən etibarən 3 oyun üçün aktyor sayını 2-dən 3-ə qaldırırıq
        $this->actingAs($owner)
            ->post(route('staffing.store'), [
                'games_count' => 3,
                'actors_per_shift' => 3,
                'receptionists_per_shift' => 2,
                'effective_from' => '2027-01-01',
                'note' => 'Yeni il dəyişikliyi',
            ])
            ->assertRedirect();

        $service = app(StaffingService::class);

        // Keçmiş gün (2026-12-20) hələ də köhnə qayda ilə (2 aktyor, 1 resepşn) hesablanır
        $past = $service->resolveRuleForGamesCount(3, Carbon::parse('2026-12-20'));
        $this->assertEquals(2, $past['base_actors']);
        $this->assertEquals(1, $past['receptionists_per_shift']);

        // Yeni tarixdən (2027-01-05) yeni qayda qüvvəyə minir (3 aktyor, 2 resepşn)
        $future = $service->resolveRuleForGamesCount(3, Carbon::parse('2027-01-05'));
        $this->assertEquals(3, $future['base_actors']);
        $this->assertEquals(2, $future['receptionists_per_shift']);
    }

    public function test_only_owner_and_director_can_manage_staffing_rules(): void
    {
        $branchAdmin = User::factory()->create();
        $branchAdmin->assignRole('BranchAdmin');

        $hr = User::factory()->create();
        $hr->assignRole('HR');

        $director = User::factory()->create();
        $director->assignRole('Director');

        $this->actingAs($branchAdmin)->get(route('staffing.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('staffing.index'))->assertForbidden();
        $this->actingAs($director)->get(route('staffing.index'))->assertOk();
    }
}
