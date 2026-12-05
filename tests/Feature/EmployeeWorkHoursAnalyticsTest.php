<?php

namespace Tests\Feature;

use App\Models\AttendanceBranch;
use App\Models\AttendanceLog;
use App\Models\AttendanceWorker;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\User;
use App\Models\WorkerTimeType;
use App\Services\EmployeeWorkHoursService;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeWorkHoursAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected User $hrUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->hrUser = User::factory()->create();
        $this->hrUser->assignRole('HR');
    }

    public function test_within_shift_hours_overtime_early_arrival_breaks_and_missing_checkout(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 15, 0, 0));

        $branch = AttendanceBranch::create([
            'name' => '28 Mall Filialı',
            'slug' => '28-mall',
            'qr_token' => 'tok-wh-28',
            'is_active' => true,
        ]);

        $shift = WorkerTimeType::create([
            'name' => '1-ci smen',
            'short_code' => '1s',
            'slug' => '1-ci-smen',
            'has_time' => true,
            'start_time' => '12:00',
            'end_time' => '19:00',
            'is_working_day' => true,
            'is_active' => true,
        ]);

        $emp = Employee::create([
            'first_name' => 'Mahmud',
            'last_name' => 'Abdalla',
            'full_name' => 'Mahmud Abdalla',
            'status' => 'active',
            'work_start_time' => '12:00',
            'work_end_time' => '19:00',
            'weekly_off_days' => 1,
            'pin_code' => '8056',
        ]);
        $emp->update(['portal_worker_id' => $emp->id]);
        $emp->branches()->attach($branch->id, ['is_primary' => true]);

        $attWorker = AttendanceWorker::create([
            'portal_worker_id' => $emp->id,
            'attendance_branch_id' => $branch->id,
            'name' => $emp->full_name,
            'pin_code' => '8056',
            'is_active' => true,
        ]);

        // Gün 1 (05.12.2026): 12:00-19:00 smeni, 11:40 giriş (+20d tez), 21:00 çıxış (+2s artıq), 30d fasilə
        EmployeeSchedule::create([
            'employee_id' => $emp->id,
            'date' => '2026-12-05',
            'worker_time_type_id' => $shift->id,
        ]);

        AttendanceLog::create([
            'worker_id' => $attWorker->id,
            'worker_name' => $emp->full_name,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'worker_time_type_id' => $shift->id,
            'date' => '2026-12-05',
            'type' => 'check_in',
            'scanned_at' => '2026-12-05 11:40:00',
            'status' => 'success',
        ]);

        AttendanceLog::create([
            'worker_id' => $attWorker->id,
            'worker_name' => $emp->full_name,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'date' => '2026-12-05',
            'type' => 'break_out',
            'scanned_at' => '2026-12-05 15:00:00',
            'reason' => 'Nahar',
            'status' => 'success',
        ]);

        AttendanceLog::create([
            'worker_id' => $attWorker->id,
            'worker_name' => $emp->full_name,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'date' => '2026-12-05',
            'type' => 'break_in',
            'scanned_at' => '2026-12-05 15:30:00',
            'break_minutes' => 30,
            'status' => 'success',
        ]);

        AttendanceLog::create([
            'worker_id' => $attWorker->id,
            'worker_name' => $emp->full_name,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'worker_time_type_id' => $shift->id,
            'date' => '2026-12-05',
            'type' => 'check_out',
            'scanned_at' => '2026-12-05 21:00:00',
            'status' => 'success',
        ]);

        // Gün 2 (06.12.2026): Çıxış vurulmayıb -> faktiki 0 dəq
        EmployeeSchedule::create([
            'employee_id' => $emp->id,
            'date' => '2026-12-06',
            'worker_time_type_id' => $shift->id,
        ]);

        AttendanceLog::create([
            'worker_id' => $attWorker->id,
            'worker_name' => $emp->full_name,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'worker_time_type_id' => $shift->id,
            'date' => '2026-12-06',
            'type' => 'check_in',
            'scanned_at' => '2026-12-06 12:15:00',
            'late_minutes' => 15,
            'status' => 'success',
        ]);

        $report = app(EmployeeWorkHoursService::class)->buildMonthlyReport($emp, '2026-12');

        // 1. Standart Aylıq Norma: Dekabr 31 gün - 4 off = 27 iş günü × 420 dəq = 11340 dəq (189 saat)
        $this->assertTrue($report['standard_norm']['is_configured']);
        $this->assertSame(27, $report['standard_norm']['working_days']);
        $this->assertSame(11340, $report['standard_norm']['total_minutes']);

        // 2. Smen Planı: 2 × 420 dəq = 840 dəq (14 saat)
        $this->assertSame(840, $report['shift_plan']['total_minutes']);
        $this->assertSame(2, $report['shift_plan']['days']);

        // 3. Faktiki Smen Daxili: Gün 1 = 420 - 30 fasilə = 390 dəq (6s 30d); Gün 2 = 0 (çıxış yoxdur)
        $this->assertSame(390, $report['actual']['total_minutes']);
        $this->assertSame(1, $report['actual']['missing_checkout_days']);

        // 4. Əlavə göstəricilər: +20d tez gəlmə, +120d artıq qalma, 15d gecikmə, 30d fasilə
        $this->assertSame(20, $report['extras']['early_arrival_minutes']);
        $this->assertSame(120, $report['extras']['overtime_minutes']);
        $this->assertSame(15, $report['extras']['late_minutes']);
        $this->assertSame(30, $report['extras']['break_minutes']);

        // Son 6 ay seçimi
        $this->assertCount(6, $report['available_months']);

        // Profil səhifəsi açılmalıdır və silinən sahələr (QR PIN kod / Sabit iş saatı) olmamalıdır
        $this->actingAs($this->hrUser)
            ->get(route('employees.show', ['employee' => $emp, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('189 saat')
            ->assertSee('14 saat')
            ->assertSee('6 s 30 d')
            ->assertSee('Çıxış vurulmayıb')
            ->assertDontSee('QR PIN kod')
            ->assertDontSee('Sabit iş saatı');

        Carbon::setTestNow();
    }

    public function test_prune_command_only_deletes_old_attendance_logs_and_schedules(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 4, 0, 0));

        $branch = AttendanceBranch::create([
            'name' => 'Sahil Filialı',
            'slug' => 'sahil',
            'qr_token' => 'tok-prune-sahil',
            'is_active' => true,
        ]);

        $emp = Employee::create([
            'first_name' => 'Test',
            'last_name' => 'Prune',
            'full_name' => 'Test Prune',
            'status' => 'active',
        ]);

        $attWorker = AttendanceWorker::create([
            'portal_worker_id' => $emp->id,
            'attendance_branch_id' => $branch->id,
            'name' => $emp->full_name,
            'pin_code' => '1234',
            'is_active' => true,
        ]);

        // Köhnə (7 ay əvvəl — May 2026): silinməlidir
        AttendanceLog::create([
            'worker_id' => $attWorker->id,
            'worker_name' => $emp->full_name,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'date' => '2026-05-15',
            'type' => 'check_in',
            'scanned_at' => '2026-05-15 10:00:00',
            'status' => 'success',
        ]);
        EmployeeSchedule::create([
            'employee_id' => $emp->id,
            'date' => '2026-05-15',
        ]);

        // Yeni (son 6 ay daxilində — Avqust 2026): qorunmalıdır
        AttendanceLog::create([
            'worker_id' => $attWorker->id,
            'worker_name' => $emp->full_name,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'date' => '2026-08-15',
            'type' => 'check_in',
            'scanned_at' => '2026-08-15 10:00:00',
            'status' => 'success',
        ]);
        EmployeeSchedule::create([
            'employee_id' => $emp->id,
            'date' => '2026-08-15',
        ]);

        $this->artisan('attendance:prune --months=6')->assertSuccessful();

        $this->assertSame(1, AttendanceLog::count());
        $this->assertSame('2026-08-15', AttendanceLog::first()->date->toDateString());
        $this->assertSame(1, EmployeeSchedule::count());
        $this->assertSame('2026-08-15', EmployeeSchedule::first()->date->toDateString());

        // İşçi və QR worker qorunmalıdır
        $this->assertDatabaseHas('employees', ['id' => $emp->id]);
        $this->assertDatabaseHas('attendance_workers', ['id' => $attWorker->id]);

        Carbon::setTestNow();
    }

    public function test_standard_monthly_norm_uses_separate_weekend_work_hours(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 12, 0, 0));

        // Dekabr 2026: 31 gün = 23 həftəiçi + 8 həftəsonu (4 off -> 19 həftəiçi + 8 həftəsonu)
        $emp = Employee::create([
            'first_name' => 'Weekend',
            'last_name' => 'Worker',
            'full_name' => 'Weekend Worker',
            'status' => 'active',
            'work_start_time' => '12:00',
            'work_end_time' => '19:00',           // 7 saat (420 dəq)
            'weekend_work_start_time' => '11:00',
            'weekend_work_end_time' => '21:00',   // 10 saat (600 dəq)
            'weekly_off_days' => 1,
        ]);

        $report = app(EmployeeWorkHoursService::class)->buildMonthlyReport($emp, '2026-12');
        $norm = $report['standard_norm'];

        $this->assertTrue($norm['is_configured']);
        $this->assertTrue($norm['has_weekend_times']);
        $this->assertSame(19, $norm['working_weekdays']);
        $this->assertSame(8, $norm['working_weekends']);
        // 19 * 420 + 8 * 600 = 7980 + 4800 = 12780 dəq (213 saat)
        $this->assertSame(12780, $norm['total_minutes']);
        $this->assertSame('213 saat', $norm['formatted']);

        Carbon::setTestNow();
    }

    public function test_unclosed_previous_day_session_expires_at_7am_and_corrupted_28h_checkout_is_ignored(): void
    {
        $branch = AttendanceBranch::create([
            'name' => '5 Mərtəbə Filialı',
            'slug' => '5-mertebe',
            'qr_token' => 'tok-5m-exp',
            'is_active' => true,
        ]);

        $emp = Employee::create([
            'first_name' => 'Gecə',
            'last_name' => 'İşçisi',
            'full_name' => 'Gecə İşçisi',
            'status' => 'active',
        ]);
        $emp->update(['portal_worker_id' => $emp->id]);

        $attWorker = AttendanceWorker::create([
            'portal_worker_id' => $emp->id,
            'attendance_branch_id' => $branch->id,
            'name' => $emp->full_name,
            'pin_code' => '1234',
            'is_active' => true,
        ]);

        // 04.12 saat 14:06 giriş edib, çıxış vurmayıb
        AttendanceLog::create([
            'worker_id' => $attWorker->id,
            'worker_name' => $emp->full_name,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'date' => '2026-12-04',
            'type' => 'check_in',
            'scanned_at' => '2026-12-04 14:06:00',
            'status' => 'success',
        ]);

        // Gecə 02:30-da (07:00-dan əvvəl) sessiya hələ açıq olmalıdır (gecə çıxışı üçün)
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 2, 30, 0));
        $this->assertNotNull($attWorker->currentCheckInLog());

        // Növbəti gün saat 09:00-da (07:00-dan sonra) dünənki açıq giriş bitmiş sayılmalıdır -> yeni Giriş açılır
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 9, 0, 0));
        $this->assertNull($attWorker->currentCheckInLog());

        // Köhnə bazada artıq düşmüş 28 saat 48 dəqiqəlik yanlış çıxış qeydi hesabatı pozmamalıdır
        AttendanceLog::create([
            'worker_id' => $attWorker->id,
            'worker_name' => $emp->full_name,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'date' => '2026-12-04',
            'type' => 'check_out',
            'scanned_at' => '2026-12-05 18:55:00',
            'status' => 'success',
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 5, 19, 30, 0));
        $report = app(EmployeeWorkHoursService::class)->buildMonthlyReport($emp, '2026-12');

        $row04 = collect($report['daily_rows'])->firstWhere('date', '2026-12-04');
        $this->assertNotNull($row04);
        $this->assertTrue($row04['missing_checkout']);
        $this->assertSame(0, $row04['worked_minutes']);
        $this->assertSame(0, $report['actual']['total_minutes']);

        Carbon::setTestNow();
    }
}
