<?php

namespace Tests\Feature;

use App\Models\AttendanceBranch;
use App\Models\Employee;
use App\Models\GameErpProfile;
use App\Models\User;
use App\Services\BranchStructureService;
use App\Services\PortalWebsiteService;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StaffingRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class BranchStructureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);
        $this->seed(StaffingRuleSeeder::class);

        $mock = Mockery::mock(PortalWebsiteService::class);
        $mock->shouldReceive('getAllGames')->andReturn([]);
        $mock->shouldReceive('getCatalogGames')->andReturn([]);
        $this->app->instance(PortalWebsiteService::class, $mock);
    }

    public function test_structure_auto_builds_slots_from_active_games_and_keeps_interns_out_of_staff_slots(): void
    {
        $branch = AttendanceBranch::create([
            'name' => 'Gənclik',
            'slug' => 'ganclik',
            'qr_token' => AttendanceBranch::generateUniqueToken(),
            'is_active' => true,
        ]);

        // 5 aktiv oyun + 1-də +1 əlavə aktyor => hər növbədə 4 aktyor + 2 resepşn = gündə 12 yer
        for ($i = 1; $i <= 5; $i++) {
            GameErpProfile::create([
                'portal_game_id' => 500 + $i,
                'attendance_branch_id' => $branch->id,
                'status' => GameErpProfile::STATUS_ACTIVE,
                'extra_actors_count' => $i === 1 ? 1 : 0,
            ]);
        }

        // Stajçı əməkdaş (ştatda yer tutmamalıdır!)
        $intern = Employee::create([
            'first_name' => 'Aygün',
            'last_name' => 'Stajçı',
            'full_name' => 'Aygün Stajçı',
            'status' => Employee::STATUS_INTERN,
            'is_intern' => true,
        ]);
        $intern->branches()->attach($branch->id, ['is_primary' => true]);

        $data = app(BranchStructureService::class)->build($branch, Carbon::today());

        $this->assertCount(4, $data['shifts'][1]['actors']);
        $this->assertCount(2, $data['shifts'][1]['receptionists']);
        $this->assertCount(4, $data['shifts'][2]['actors']);
        $this->assertCount(2, $data['shifts'][2]['receptionists']);
        $this->assertEquals(12, $data['summary']['planned']);
        $this->assertEquals(0, $data['summary']['assigned']); // Stajçı ştat xanasına düşməyib!
        $this->assertCount(1, $data['interns']);

        // Səhifə 200 OK ilə render olunur və stajçı yan siyahıda görünür
        $owner = User::factory()->create();
        $owner->assignRole('Owner');

        $this->actingAs($owner)
            ->get(route('branches.show', ['branch' => $branch->id, 'tab' => 'structure']))
            ->assertOk()
            ->assertSee('Aygün Stajçı')
            ->assertSee('Boşdur');
    }
}
