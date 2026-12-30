<?php

namespace Tests\Feature;

use App\Models\AttendanceBranch;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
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

class BranchScheduleTest extends TestCase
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
        $mock->shouldReceive('getHolidays')->andReturn([]);
        $this->app->instance(PortalWebsiteService::class, $mock);
    }

    public function test_branch_admin_can_plan_shifts_double_shift_admin_flag_and_substitute(): void
    {
        $branchA = AttendanceBranch::create([
            'name' => 'Sahil',
            'slug' => 'sahil',
            'qr_token' => AttendanceBranch::generateUniqueToken(),
            'is_active' => true,
        ]);

        $branchB = AttendanceBranch::create([
            'name' => 'Gənclik',
            'slug' => 'ganclik',
            'qr_token' => AttendanceBranch::generateUniqueToken(),
            'is_active' => true,
        ]);

        GameErpProfile::create([
            'portal_game_id' => 901,
            'attendance_branch_id' => $branchA->id,
            'status' => GameErpProfile::STATUS_ACTIVE,
            'extra_actors_count' => 0,
        ]);

        $empA = Employee::create([
            'first_name' => 'Nigar',
            'last_name' => 'Əliyeva',
            'full_name' => 'Nigar Əliyeva',
            'status' => Employee::STATUS_ACTIVE,
        ]);
        $empA->branches()->attach($branchA->id, ['is_primary' => true]);

        $subEmp = Employee::create([
            'first_name' => 'Tural',
            'last_name' => 'Əvəzedici',
            'full_name' => 'Tural Əvəzedici',
            'status' => Employee::STATUS_ACTIVE,
        ]);
        $subEmp->branches()->attach($branchB->id, ['is_primary' => true]);

        $branchAdmin = User::factory()->create();
        $branchAdmin->assignRole('BranchAdmin');
        $branchAdmin->assignedBranches()->attach($branchA->id);

        $date = '2026-12-30';

        // 1. Filial admini Nigar üçün ikiqat (1+2) növbə + Admin bayrağı təyin edir
        $this->actingAs($branchAdmin)
            ->post(route('branches.schedule.save-cell', $branchA), [
                'employee_id' => $empA->id,
                'date' => $date,
                'shift_number' => '3',
                'role_slot' => 'actor',
                'is_branch_admin' => '1',
            ])
            ->assertRedirect();

        $sched = EmployeeSchedule::where('employee_id', $empA->id)->whereDate('date', $date)->firstOrFail();
        $this->assertEquals(EmployeeSchedule::SHIFT_DOUBLE, $sched->shift_number);
        $this->assertTrue($sched->is_double_shift);
        $this->assertTrue($sched->is_branch_admin);

        // 2. Başqa filialdan Tural-ı 2-ci növbəyə resepşn əvəzedicisi kimi əlavə edir
        $this->actingAs($branchAdmin)
            ->post(route('branches.schedule.substitute', $branchA), [
                'employee_id' => $subEmp->id,
                'date' => $date,
                'shift_number' => '2',
                'role_slot' => 'reception',
            ])
            ->assertRedirect();

        // 3. Struktur servisi Nigar-ı həm 1-ci, həm 2-ci növbədə aktyor + günün admini kimi; Tural-ı 2-ci növbədə resepşn kimi göstərir
        $struct = app(BranchStructureService::class)->build($branchA, Carbon::parse($date));
        $this->assertEquals('Nigar Əliyeva', $struct['branch_admin']['name']);
        $this->assertEquals('Nigar Əliyeva', $struct['shifts'][1]['actors'][0]['name']);
        $this->assertEquals('Nigar Əliyeva', $struct['shifts'][2]['actors'][0]['name']);
        $this->assertEquals('Tural Əvəzedici', $struct['shifts'][2]['receptionists'][0]['name']);

        // 4. Qrafik tab-ı 200 OK ilə açılır
        $this->actingAs($branchAdmin)
            ->get(route('branches.show', ['branch' => $branchA->id, 'tab' => 'schedule', 'start' => $date]))
            ->assertOk()
            ->assertSee('Nigar Əliyeva')
            ->assertSee('Tural Əvəzedici');

        // 5. Filial A-nın admini Filial B-nin qrafikinə müdaxilə edə bilmir (403)
        $this->actingAs($branchAdmin)
            ->post(route('branches.schedule.save-cell', $branchB), [
                'employee_id' => $subEmp->id,
                'date' => $date,
                'shift_number' => '1',
                'role_slot' => 'actor',
            ])
            ->assertForbidden();
    }
}
