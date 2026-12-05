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

    public function test_structure_shows_only_populated_roles_with_executive_and_assistant_hierarchy(): void
    {
        $officeBranch = AttendanceBranch::create([
            'name' => 'Ofis',
            'slug' => 'ofis',
            'qr_token' => 'token-ofis-dyn',
            'is_active' => true,
        ]);

        $activeBranch = AttendanceBranch::create([
            'name' => '28 Mall Filialı',
            'slug' => '28-mall',
            'qr_token' => 'token-28-mall-dyn',
            'is_active' => true,
        ]);

        AttendanceBranch::create([
            'name' => 'Bağlı Filial',
            'slug' => 'bagli-filial',
            'qr_token' => 'token-bagli-dyn',
            'is_active' => false,
        ]);

        $directorType = WorkerType::create([
            'name' => 'Direktor',
            'slug' => 'direktor',
            'short_code' => 'dir',
            'scope' => WorkerType::SCOPE_OFFICE,
            'category' => WorkerType::CATEGORY_MANAGEMENT,
            'tabel_sort_order' => 95,
            'is_active' => true,
        ]);

        $deputyDirType = WorkerType::create([
            'name' => 'Direktor Müavini',
            'slug' => 'direktor-muavini',
            'short_code' => 'dir-m',
            'scope' => WorkerType::SCOPE_OFFICE,
            'category' => WorkerType::CATEGORY_MANAGEMENT,
            'tabel_sort_order' => 100,
            'is_active' => true,
        ]);

        $hrType = WorkerType::create([
            'name' => 'HR',
            'slug' => 'hr',
            'short_code' => 'hr',
            'scope' => WorkerType::SCOPE_OFFICE,
            'category' => WorkerType::CATEGORY_MANAGEMENT,
            'tabel_sort_order' => 105,
            'is_active' => true,
        ]);

        $muhasibType = WorkerType::create([
            'name' => 'Mühasib',
            'slug' => 'muhasib',
            'short_code' => 'müh',
            'scope' => WorkerType::SCOPE_OFFICE,
            'category' => WorkerType::CATEGORY_SUPPORT,
            'tabel_sort_order' => 110,
            'is_active' => true,
        ]);

        $muhasibAsstType = WorkerType::create([
            'name' => 'Mühasib köməkçisi',
            'slug' => 'muhasib-komekcisi',
            'short_code' => 'müh-k',
            'scope' => WorkerType::SCOPE_OFFICE,
            'category' => WorkerType::CATEGORY_SUPPORT,
            'tabel_sort_order' => 115,
            'is_active' => true,
        ]);

        // Boş ofis vəzifəsi — heç bir aktiv işçisi yoxdur, sxemdə GÖRÜNMƏMƏLİDİR
        WorkerType::create([
            'name' => 'Auditor',
            'slug' => 'auditor',
            'short_code' => 'aud',
            'scope' => WorkerType::SCOPE_OFFICE,
            'category' => WorkerType::CATEGORY_SUPPORT,
            'tabel_sort_order' => 120,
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

        // Aktiv ofis işçiləri (2 nəfər Direktor — hər biri ayrı kartda görünməlidir)
        $dirEmp = Employee::create(['first_name' => 'Azər', 'last_name' => 'Məmmədov', 'full_name' => 'Azər Məmmədov', 'status' => 'active']);
        $dirEmp->branches()->attach($officeBranch->id, ['is_primary' => true]);
        $dirEmp->workerTypes()->attach($directorType->id, ['is_primary' => true]);

        $dirEmp2 = Employee::create(['first_name' => 'Nicat', 'last_name' => 'Əhmədov', 'full_name' => 'Nicat Əhmədov', 'status' => 'active']);
        $dirEmp2->branches()->attach($officeBranch->id, ['is_primary' => true]);
        $dirEmp2->workerTypes()->attach($directorType->id, ['is_primary' => true]);

        $deputyEmp = Employee::create(['first_name' => 'Nihad', 'last_name' => 'Müavinov', 'full_name' => 'Nihad Müavinov', 'status' => 'active']);
        $deputyEmp->branches()->attach($officeBranch->id, ['is_primary' => true]);
        $deputyEmp->workerTypes()->attach($deputyDirType->id, ['is_primary' => true]);

        $hrEmp = Employee::create(['first_name' => 'Röya', 'last_name' => 'İsmayılova', 'full_name' => 'Röya İsmayılova', 'status' => 'active']);
        $hrEmp->branches()->attach($officeBranch->id, ['is_primary' => true]);
        $hrEmp->workerTypes()->attach($hrType->id, ['is_primary' => true]);

        $muhasibEmp = Employee::create(['first_name' => 'Aytən', 'last_name' => 'Abışova', 'full_name' => 'Aytən Abışova', 'status' => 'active']);
        $muhasibEmp->branches()->attach($officeBranch->id, ['is_primary' => true]);
        $muhasibEmp->workerTypes()->attach($muhasibType->id, ['is_primary' => true]);

        $asstEmp = Employee::create(['first_name' => 'Turanə', 'last_name' => 'Muxtarova', 'full_name' => 'Turanə Muxtarova', 'status' => 'active']);
        $asstEmp->branches()->attach($officeBranch->id, ['is_primary' => true]);
        $asstEmp->workerTypes()->attach($muhasibAsstType->id, ['is_primary' => true]);

        // Filial işçisi + işdən çıxmış işçi
        $branchEmp = Employee::create(['first_name' => 'Amin', 'last_name' => 'Əsgərov', 'full_name' => 'Amin Əsgərov', 'status' => 'active']);
        $branchEmp->branches()->attach($activeBranch->id, ['is_primary' => true]);
        $branchEmp->workerTypes()->attach([
            $adminType->id => ['is_primary' => true],
            $resType->id => ['is_primary' => false],
        ]);

        $dismissedEmp = Employee::create(['first_name' => 'Köhnə', 'last_name' => 'İşçi', 'full_name' => 'Köhnə İşçi', 'status' => 'dismissed']);
        $dismissedEmp->branches()->attach($activeBranch->id, ['is_primary' => true]);
        $dismissedEmp->workerTypes()->attach($resType->id, ['is_primary' => true]);

        // 1. Bütün qrup baxışı: Direktorlar (ayrı-ayrı kartlar) -> Direktor Müavini -> Digər vəzifələr; boş Auditor görünməməlidir
        $resp = $this->actingAs($this->hrUser)->get(route('structure.index'));
        $resp->assertOk()
            ->assertSeeInOrder(['Azər Məmmədov', 'Nicat Əhmədov', 'Nihad Müavinov', 'Röya İsmayılova', 'Aytən Abışova', 'Turanə Muxtarova'])
            ->assertSee('28 Mall Filialı')
            ->assertDontSee('Auditor')
            ->assertDontSee('vakant')
            ->assertDontSee('Bağlı Filial')
            ->assertDontSee('Köhnə İşçi');

        // Hər 6 aktiv ofis işçisinin öz ayrı kartı olmalıdır (bir kartda birləşməməlidir)
        $this->assertSame(6, substr_count($resp->getContent(), 'class="org-node org-person-card'));

        // Mühasib köməkçisi birbaşa Mühasib kartının uşağı kimi qurulmalıdır
        $officeChart = $resp->viewData('officeChart');
        $muhasibNode = collect($officeChart['departments'])->firstWhere('slug', 'muhasib');
        $this->assertNotNull($muhasibNode);
        $this->assertCount(1, $muhasibNode['children']);
        $this->assertSame('muhasib-komekcisi', $muhasibNode['children'][0]['slug']);
        // Mühasib köməkçisi üst sırada ayrıca dayanmamalıdır
        $this->assertNull(collect($officeChart['departments'])->firstWhere('slug', 'muhasib-komekcisi'));

        // "Ofis" filialı aşağıdakı Filiallar siyahısında dublikat olmamalıdır
        $branchSummaries = $resp->viewData('branchSummaries');
        $this->assertCount(1, $branchSummaries);
        $this->assertSame('28 Mall Filialı', $branchSummaries->first()['branch']->name);

        // 2. Filial sxemi (Director baxışı, boş Kurator yoxdursa göstərilməməlidir)
        $branchResp = $this->actingAs($this->directorUser)
            ->get(route('structure.index', ['scope' => $activeBranch->id]));
        $branchResp->assertOk()
            ->assertSeeInOrder(['28 Mall Filialı', 'Administrator', 'Amin Əsgərov', 'Resepşn'])
            ->assertSee(route('employees.show', $branchEmp))
            ->assertDontSee('vakant')
            ->assertDontSee('Köhnə İşçi');

        // 3. İşçi profili səhifəsi hər işçi üçün avtomatik açılmalıdır
        $this->actingAs($this->hrUser)
            ->get(route('employees.show', $branchEmp))
            ->assertOk()
            ->assertSee('Amin Əsgərov')
            ->assertSee('28 Mall Filialı')
            ->assertSee('Administrator')
            ->assertSee('Resepşn');

        $this->actingAs($this->directorUser)
            ->get(route('employees.show', $dirEmp))
            ->assertOk()
            ->assertSee('Azər Məmmədov')
            ->assertSee('Direktor')
            ->assertDontSee('Redaktə et');
    }
}
