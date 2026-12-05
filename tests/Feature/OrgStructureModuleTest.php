<?php

namespace Tests\Feature;

use App\Models\AttendanceBranch;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkerType;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrgStructureModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrUser;
    protected User $directorUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->hrUser = User::factory()->create();
        $this->hrUser->assignRole('HR');

        $this->directorUser = User::factory()->create();
        $this->directorUser->assignRole('Director');
    }

    public function test_structure_builds_dynamically_from_active_branches_and_only_active_employees(): void
    {
        $activeBranch = AttendanceBranch::create([
            'name' => '28 Mall Filialı',
            'slug' => '28-mall',
            'qr_token' => 'token-28-mall-dyn',
            'is_active' => true,
        ]);

        $inactiveBranch = AttendanceBranch::create([
            'name' => 'Bağlı Filial',
            'slug' => 'bagli-filial',
            'qr_token' => 'token-bagli-dyn',
            'is_active' => false,
        ]);

        $kuratorType = WorkerType::create([
            'name' => 'Kurator',
            'slug' => 'kurator',
            'short_code' => 'kur',
            'scope' => WorkerType::SCOPE_BRANCH,
            'category' => WorkerType::CATEGORY_MANAGEMENT,
            'tabel_sort_order' => 10,
            'is_active' => true,
        ]);

        $adminType = WorkerType::create([
            'name' => 'Administrator',
            'slug' => 'administrator',
            'short_code' => 'adm',
            'scope' => WorkerType::SCOPE_BRANCH,
            'category' => WorkerType::CATEGORY_MANAGEMENT,
            'tabel_sort_order' => 20,
            'is_active' => true,
        ]);

        $resType = WorkerType::create([
            'name' => 'Resepşn',
            'slug' => 'resepsn',
            'short_code' => 'res',
            'scope' => WorkerType::SCOPE_BRANCH,
            'category' => WorkerType::CATEGORY_OPERATIONAL,
            'tabel_sort_order' => 40,
            'is_active' => true,
        ]);

        $hrOfficeType = WorkerType::create([
            'name' => 'HR',
            'slug' => 'hr',
            'short_code' => 'hr',
            'scope' => WorkerType::SCOPE_OFFICE,
            'category' => WorkerType::CATEGORY_MANAGEMENT,
            'tabel_sort_order' => 105,
            'is_active' => true,
        ]);

        // Aktiv ofis işçisi
        $officeEmp = Employee::create([
            'first_name' => 'Gülnur',
            'last_name' => 'Mirzəyeva',
            'full_name' => 'Gülnur Mirzəyeva',
            'status' => 'active',
        ]);
        $officeEmp->workerTypes()->attach($hrOfficeType->id, ['is_primary' => true]);

        // Aktiv filial işçisi (çoxvəzifəli: Administrator + Resepşn)
        $activeBranchEmp = Employee::create([
            'first_name' => 'Amin',
            'last_name' => 'Əsgərov',
            'full_name' => 'Amin Əsgərov',
            'status' => 'active',
        ]);
        $activeBranchEmp->branches()->attach($activeBranch->id, ['is_primary' => true]);
        $activeBranchEmp->workerTypes()->attach([
            $adminType->id => ['is_primary' => true],
            $resType->id => ['is_primary' => false],
        ]);

        // İşdən çıxmış və deaktiv işçilər — strukturda GÖRÜNMƏMƏLİDİR
        $dismissedEmp = Employee::create([
            'first_name' => 'Köhnə',
            'last_name' => 'İşçi',
            'full_name' => 'Köhnə İşçi',
            'status' => 'dismissed',
        ]);
        $dismissedEmp->branches()->attach($activeBranch->id, ['is_primary' => true]);
        $dismissedEmp->workerTypes()->attach($kuratorType->id, ['is_primary' => true]);

        $inactiveEmp = Employee::create([
            'first_name' => 'Deaktiv',
            'last_name' => 'İşçi',
            'full_name' => 'Deaktiv İşçi',
            'status' => 'inactive',
        ]);
        $inactiveEmp->branches()->attach($activeBranch->id, ['is_primary' => true]);
        $inactiveEmp->workerTypes()->attach($resType->id, ['is_primary' => true]);

        // 1. Bütün qrup baxışı
        $allResp = $this->actingAs($this->hrUser)->get(route('structure.index'));
        $allResp->assertOk()
            ->assertSee('Portal Games')
            ->assertSee('Gülnur Mirzəyeva')
            ->assertSee('28 Mall Filialı')
            ->assertDontSee('Bağlı Filial')
            ->assertDontSee('Köhnə İşçi')
            ->assertDontSee('Deaktiv İşçi');

        // 2. Filial sxemi baxışı (Director da görə bilməlidir)
        $branchResp = $this->actingAs($this->directorUser)
            ->get(route('structure.index', ['scope' => $activeBranch->id]));
        $branchResp->assertOk()
            ->assertSee('28 Mall Filialı')
            ->assertSee('Amin Əsgərov')
            ->assertSee('vakant') // Kurator işdən çıxdığı üçün vakant görünməlidir
            ->assertDontSee('Köhnə İşçi')
            ->assertDontSee('Deaktiv İşçi');

        // 3. Yeni aktiv filial əlavə edildikdə dərhal görünməlidir
        AttendanceBranch::create([
            'name' => 'Yeni Nizami Filialı',
            'slug' => 'yeni-nizami',
            'qr_token' => 'token-nizami-dyn',
            'is_active' => true,
        ]);

        $this->actingAs($this->hrUser)
            ->get(route('structure.index'))
            ->assertOk()
            ->assertSee('Yeni Nizami Filialı');
    }
}
