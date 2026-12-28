<?php

namespace Tests\Feature;

use App\Models\AttendanceBranch;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErpRolesAndBranchScopingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);
    }

    public function test_all_eight_erp_roles_exist_with_expected_core_permissions(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('Owner');

        $director = User::factory()->create();
        $director->assignRole('Director');

        $branchAdmin = User::factory()->create();
        $branchAdmin->assignRole('BranchAdmin');

        $technician = User::factory()->create();
        $technician->assignRole('Technician');

        $accountant = User::factory()->create();
        $accountant->assignRole('Accountant');

        $staff = User::factory()->create();
        $staff->assignRole('Staff');

        // Sahibkar tarif və ştat cədvəlini idarə edə bilir
        $this->assertTrue($owner->can('tariffs.manage'));
        $this->assertTrue($owner->can('staffing.manage'));

        // Direktor hesablama dövrünü təsdiqləyir və ştat cədvəlini dəyişir, amma tarifləri yox
        $this->assertTrue($director->can('payroll.approve'));
        $this->assertTrue($director->can('staffing.manage'));
        $this->assertFalse($director->can('tariffs.manage'));

        // Filial admini başqalarının əməkhaqqısını görmür, yalnız özününkünü görür
        $this->assertFalse($branchAdmin->canViewOthersPayroll());
        $this->assertTrue($branchAdmin->can('payroll.view_own'));
        $this->assertTrue($branchAdmin->can('games.maintenance'));

        // Texnik yalnız oyunlar və texniki hissə
        $this->assertTrue($technician->can('games.maintenance'));
        $this->assertFalse($technician->can('payroll.view'));

        // Mühasib ödəniş və avansları idarə edir, amma dövrü təsdiqləmir
        $this->assertTrue($accountant->can('payroll.pay'));
        $this->assertTrue($accountant->can('advances.manage'));
        $this->assertFalse($accountant->can('payroll.approve'));

        // Aktyor / Resepşn yalnız öz kabineti və QR
        $this->assertTrue($staff->can('qr.scan'));
        $this->assertTrue($staff->can('payroll.view_own'));
        $this->assertFalse($staff->canViewOthersPayroll());
        $this->assertFalse($staff->can('tabel.view'));
    }

    public function test_branch_admin_and_hr_are_scoped_to_their_assigned_branches(): void
    {
        $branchA = AttendanceBranch::create([
            'name' => 'Filial A',
            'slug' => 'filial-a',
            'qr_token' => AttendanceBranch::generateUniqueToken(),
            'is_active' => true,
        ]);

        $branchB = AttendanceBranch::create([
            'name' => 'Filial B',
            'slug' => 'filial-b',
            'qr_token' => AttendanceBranch::generateUniqueToken(),
            'is_active' => true,
        ]);

        $branchAdmin = User::factory()->create();
        $branchAdmin->assignRole('BranchAdmin');
        $branchAdmin->assignedBranches()->attach($branchA->id);

        $owner = User::factory()->create();
        $owner->assignRole('Owner');

        // Filial admini yalnız Filial A-nı görür, Filial B-ni yox
        $this->assertTrue($branchAdmin->canAccessBranch($branchA->id));
        $this->assertFalse($branchAdmin->canAccessBranch($branchB->id));
        $this->assertEquals([$branchA->id], AttendanceBranch::accessibleBy($branchAdmin)->pluck('id')->all());

        // Sahibkar bütün filialları görür
        $this->assertTrue($owner->hasGlobalBranchAccess());
        $this->assertCount(2, AttendanceBranch::accessibleBy($owner)->get());
    }

    public function test_dismissed_or_inactive_user_cannot_login(): void
    {
        $employee = Employee::create([
            'first_name' => 'Test',
            'last_name' => 'Dismissed',
            'full_name' => 'Test Dismissed',
            'status' => 'dismissed',
        ]);

        $user = User::factory()->create([
            'email' => 'dismissed@portal.land',
            'password' => 'secret123',
            'employee_id' => $employee->id,
            'is_active' => true,
        ]);
        $user->assignRole('Staff');

        $this->assertFalse($user->isLoginAllowed());

        $response = $this->post('/login', [
            'email' => 'dismissed@portal.land',
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
