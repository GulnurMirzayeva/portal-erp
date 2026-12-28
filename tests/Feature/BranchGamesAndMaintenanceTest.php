<?php

namespace Tests\Feature;

use App\Models\AttendanceBranch;
use App\Models\GameErpProfile;
use App\Models\GameMaintenanceLog;
use App\Models\User;
use App\Services\PortalWebsiteService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class BranchGamesAndMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $mock = Mockery::mock(PortalWebsiteService::class);
        $mock->shouldReceive('getAllGames')->andReturn([]);
        $mock->shouldReceive('getCatalogGames')->andReturn([
            [
                'id' => 101,
                'branch_id' => 10,
                'name' => 'Saw 2',
                'name_az' => 'Saw 2',
                'name_ru' => 'Пила 2',
                'game_time' => 60,
                'min_players' => 2,
                'max_players' => 6,
                'age' => '16+',
                'price_weekday' => 20,
                'price_weekend' => 25,
                'languages' => ['AZ', 'RU'],
            ],
        ]);
        $this->app->instance(PortalWebsiteService::class, $mock);
    }

    public function test_branch_admin_can_update_game_erp_profile_and_extra_actors(): void
    {
        $branch = AttendanceBranch::create([
            'portal_branch_id' => 10,
            'name' => 'Nizami',
            'slug' => 'nizami',
            'qr_token' => AttendanceBranch::generateUniqueToken(),
            'is_active' => true,
        ]);

        $branchAdmin = User::factory()->create();
        $branchAdmin->assignRole('BranchAdmin');
        $branchAdmin->assignedBranches()->attach($branch->id);

        $this->actingAs($branchAdmin)
            ->put(route('branches.games.profile.upsert', ['branch' => $branch->id, 'portalGameId' => 101]), [
                'status' => GameErpProfile::STATUS_ACTIVE,
                'extra_actors_count' => 1,
                'scenario_actors_count' => 2,
                'fear_level' => 5,
                'difficulty_level' => 4,
                'safety_rules' => 'Kask taxmaq məcburidir.',
            ])
            ->assertRedirect();

        $profile = GameErpProfile::where('portal_game_id', 101)->firstOrFail();
        $this->assertEquals(1, $profile->extra_actors_count);
        $this->assertEquals(GameErpProfile::STATUS_ACTIVE, $profile->status);
        $this->assertTrue($profile->countsForStaffing());

        // Filialın Oyunlar tab-ında +1 aktyor görünür
        $this->actingAs($branchAdmin)
            ->get(route('branches.show', ['branch' => $branch->id, 'tab' => 'games']))
            ->assertOk()
            ->assertSee('Saw 2')
            ->assertSee('+1');
    }

    public function test_technician_can_log_and_resolve_maintenance_but_cannot_edit_game_profile(): void
    {
        $branch = AttendanceBranch::create([
            'portal_branch_id' => 10,
            'name' => 'Gənclik',
            'slug' => 'ganclik',
            'qr_token' => AttendanceBranch::generateUniqueToken(),
            'is_active' => true,
        ]);

        $tech = User::factory()->create();
        $tech->assignRole('Technician');

        // Texnik profilin biznes sahələrini redaktə edə bilmir (403)
        $this->actingAs($tech)
            ->put(route('branches.games.profile.upsert', ['branch' => $branch->id, 'portalGameId' => 101]), [
                'status' => GameErpProfile::STATUS_CLOSED,
                'extra_actors_count' => 2,
            ])
            ->assertForbidden();

        // Texnik nasazlıq qeyd edir
        $this->actingAs($tech)
            ->post(route('branches.games.maintenance.store', ['branch' => $branch->id, 'portalGameId' => 101]), [
                'type' => 'issue',
                'severity' => 'high',
                'title' => 'Maqnit kilid işləmir',
                'description' => '2-ci otağın qapısı açılmır',
            ])
            ->assertRedirect();

        $log = GameMaintenanceLog::firstOrFail();
        $this->assertEquals(GameMaintenanceLog::STATUS_OPEN, $log->status);

        // Texnik nasazlığı həll olunmuş kimi bağlayır
        $this->actingAs($tech)
            ->patch(route('branches.games.maintenance.resolve', ['branch' => $branch->id, 'log' => $log->id]), [
                'resolution_note' => 'Kilid dəyişdirildi',
            ])
            ->assertRedirect();

        $this->assertEquals(GameMaintenanceLog::STATUS_RESOLVED, $log->fresh()->status);
        $this->assertNotNull($log->fresh()->resolved_at);
    }
}
