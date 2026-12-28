<?php

namespace Tests\Feature;

use App\Models\AttendanceBranch;
use App\Models\User;
use App\Services\PortalWebsiteService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class BranchPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        // Test zamanı portal.land xarici şəbəkə/DB sorğusu etməsin
        $mock = Mockery::mock(PortalWebsiteService::class);
        $mock->shouldReceive('getAllGames')->andReturn([]);
        $this->app->instance(PortalWebsiteService::class, $mock);
    }

    public function test_branch_cards_page_supports_brand_filter_and_branch_scoping(): void
    {
        $branchA = AttendanceBranch::create([
            'name' => 'Gənclik',
            'slug' => 'ganclik',
            'brand' => AttendanceBranch::BRAND_PORTAL_GAMES,
            'qr_token' => AttendanceBranch::generateUniqueToken(),
            'is_active' => true,
        ]);

        $branchB = AttendanceBranch::create([
            'name' => 'Kids Park',
            'slug' => 'kids-park',
            'brand' => AttendanceBranch::BRAND_PORTAL_KIDS,
            'qr_token' => AttendanceBranch::generateUniqueToken(),
            'is_active' => true,
        ]);

        $owner = User::factory()->create();
        $owner->assignRole('Owner');

        // Sahibkar brend filtri ilə yalnız Portal Kids filialını görür
        $this->actingAs($owner)
            ->get(route('branches.index', ['brand' => 'portal_kids']))
            ->assertOk()
            ->assertSee('Kids Park')
            ->assertDontSee('Gənclik');

        // Filial admini yalnız öz filialını görür, başqa filiala 403 alır
        $branchAdmin = User::factory()->create();
        $branchAdmin->assignRole('BranchAdmin');
        $branchAdmin->assignedBranches()->attach($branchA->id);

        $this->actingAs($branchAdmin)
            ->get(route('branches.index'))
            ->assertOk()
            ->assertSee('Gənclik')
            ->assertDontSee('Kids Park');

        $this->actingAs($branchAdmin)
            ->get(route('branches.show', $branchB))
            ->assertForbidden();
    }

    public function test_branch_page_tabs_respect_role_permissions(): void
    {
        $branch = AttendanceBranch::create([
            'name' => 'Nizami',
            'slug' => 'nizami',
            'brand' => AttendanceBranch::BRAND_PORTAL_GAMES,
            'qr_token' => AttendanceBranch::generateUniqueToken(),
            'is_active' => true,
        ]);

        // Filial admini: Oyunlar, Struktur, Qrafik, Tabel, Ərizələr görür, amma Əməkhaqqı tab-ını GÖRMÜR
        $branchAdmin = User::factory()->create();
        $branchAdmin->assignRole('BranchAdmin');
        $branchAdmin->assignedBranches()->attach($branch->id);

        $this->actingAs($branchAdmin)
            ->get(route('branches.show', $branch))
            ->assertOk()
            ->assertSee('Oyunlar')
            ->assertSee('Struktur')
            ->assertDontSee('tab=payroll');

        // Texnik: Yalnız Oyunlar tab-ını görür
        $tech = User::factory()->create();
        $tech->assignRole('Technician');

        $this->actingAs($tech)
            ->get(route('branches.show', $branch))
            ->assertOk()
            ->assertSee('Oyunlar')
            ->assertDontSee('tab=payroll')
            ->assertDontSee('tab=structure');

        // Sahibkar: Əməkhaqqı daxil bütün tab-ları görür və pasportu yeniləyə bilir
        $owner = User::factory()->create();
        $owner->assignRole('Owner');

        $this->actingAs($owner)
            ->get(route('branches.show', $branch))
            ->assertOk()
            ->assertSee('tab=payroll');

        $this->actingAs($owner)
            ->put(route('branches.passport.update', $branch), [
                'brand' => 'portal_kids',
                'status' => 'active',
                'area_sqm' => 240.5,
                'shift_boundary_time' => '17:30',
            ])
            ->assertRedirect();

        $this->assertEquals('portal_kids', $branch->fresh()->brand);
        $this->assertEquals('17:30', $branch->fresh()->shift_boundary_time);
    }
}
