<?php

namespace Tests\Feature;

use App\Models\AttendanceBranch;
use App\Models\Employee;
use App\Models\User;
use App\Services\HrStaffingReportService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StaffingRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrStaffingReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);
        $this->seed(StaffingRuleSeeder::class);
    }

    public function test_sahil_december_example_5_actual_of_7_planned_shows_minus_2_missing(): void
    {
        $sahil = AttendanceBranch::create([
            'name' => 'Sahil',
            'slug' => 'sahil',
            'qr_token' => AttendanceBranch::generateUniqueToken(),
            'is_active' => true,
        ]);

        // 5 nəfər ştat işçisi (Dekabr 2026-da işləyib)
        for ($i = 1; $i <= 5; $i++) {
            $emp = Employee::create([
                'first_name' => 'İşçi',
                'last_name' => "#{$i}",
                'full_name' => "Sahil İşçi #{$i}",
                'status' => Employee::STATUS_ACTIVE,
                'is_intern' => false,
                'hire_date' => '2026-11-01',
            ]);
            $emp->branches()->attach($sahil->id, ['is_primary' => true]);
        }

        // 1 nəfər stajçı (ştatda yer tutmamalıdır!)
        $intern = Employee::create([
            'first_name' => 'Stajçı',
            'last_name' => 'Test',
            'full_name' => 'Stajçı Test',
            'status' => Employee::STATUS_INTERN,
            'is_intern' => true,
            'hire_date' => '2026-12-01',
        ]);
        $intern->branches()->attach($sahil->id, ['is_primary' => true]);

        // 1 nəfər Noyabrda işdən çıxıb (Dekabrda sayılmamalıdır, amma Noyabrda sayılmalıdır!)
        $leftInNov = Employee::create([
            'first_name' => 'Köhnə',
            'last_name' => 'İşçi',
            'full_name' => 'Köhnə İşçi',
            'status' => Employee::STATUS_DISMISSED,
            'is_intern' => false,
            'hire_date' => '2026-01-10',
            'dismissal_date' => '2026-11-20',
        ]);
        $leftInNov->branches()->attach($sahil->id, ['is_primary' => true]);

        $owner = User::factory()->create();
        $owner->assignRole('Owner');

        // HR/Admin Dekabr üçün Sahilin ümumi ştatını 7 nəfər təyin edir
        $this->actingAs($owner)
            ->post(route('hr-staffing.save-plan'), [
                'attendance_branch_id' => $sahil->id,
                'year' => 2026,
                'month' => 12,
                'planned_headcount' => 7,
            ])
            ->assertRedirect();

        $report = app(HrStaffingReportService::class)->buildReport($owner, 2026, 12);

        $dec = $report['month_details'][0];
        $this->assertEquals('Sahil', $dec['branch']->name);
        $this->assertEquals(7, $dec['planned']);
        $this->assertEquals(5, $dec['actual']);
        $this->assertEquals(-2, $dec['diff']);
        $this->assertEquals(2, $dec['missing']);
        $this->assertEquals(1, $dec['interns']);

        // Noyabrda isə işdən çıxan işçi də işlədiyinə görə 6 nəfər olmalıdır
        $novCell = $report['matrix_rows'][0]['months'][11];
        $this->assertEquals(6, $novCell['actual']);

        // Səhifə və Excel ixrac 200 OK qaytarır
        $this->actingAs($owner)
            ->get(route('hr-staffing.index', ['year' => 2026, 'month' => 12]))
            ->assertOk()
            ->assertSee('Sahil')
            ->assertSee('-2 nəfər çatışmır');

        $this->actingAs($owner)
            ->get(route('hr-staffing.export', ['year' => 2026, 'month' => 12]))
            ->assertOk();
    }
}
