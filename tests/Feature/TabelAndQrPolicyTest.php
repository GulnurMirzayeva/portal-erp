<?php

namespace Tests\Feature;

use App\Models\AttendanceBranch;
use App\Models\AttendanceLog;
use App\Models\AttendanceWorker;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\User;
use App\Models\WorkerTimeType;
use App\Models\WorkerType;
use App\Services\AttendanceService;
use App\Services\EmployeeService;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\WorkerTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TabelAndQrPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);
        $this->seed(WorkerTypeSeeder::class);
    }

    private function createUserWithRole(string $role): User
    {
        $u = User::factory()->create();
        $u->assignRole($role);
        return $u;
    }

    private function createBranch(string $name, int $portalId = 1): AttendanceBranch
    {
        return AttendanceBranch::create([
            'portal_branch_id' => $portalId,
            'name' => $name,
            'slug' => Str::slug($name),
            'qr_token' => Str::random(24),
            'latitude' => 40.3777,
            'longitude' => 49.8920,
            'radius_meters' => 200,
            'is_active' => true,
        ]);
    }

    private function createShift(string $name, string $code, string $start, string $end, int $grace = 15): WorkerTimeType
    {
        return WorkerTimeType::create([
            'name' => $name,
            'short_code' => $code,
            'slug' => Str::slug($name) . '-' . Str::random(4),
            'has_time' => true,
            'start_time' => $start,
            'end_time' => $end,
            'grace_period_minutes' => $grace,
            'is_working_day' => true,
            'is_paid' => true,
            'badge_color' => '#107c41',
            'sort_order' => 10,
            'is_active' => true,
        ]);
    }

    public function test_role_policy_toggles_can_be_switched_dynamically_per_role(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $kurator = WorkerType::where('slug', 'kurator')->firstOrFail();

        $this->assertFalse($kurator->require_late_explanation);

        $this->actingAs($admin)
            ->patchJson(route('worker-types.toggle-policy', $kurator), ['field' => 'require_late_explanation'])
            ->assertOk()
            ->assertJson(['success' => true, 'field' => 'require_late_explanation', 'value' => true]);

        $this->assertTrue($kurator->fresh()->require_late_explanation);

        // Yenidən söndürmək
        $this->actingAs($admin)
            ->patchJson(route('worker-types.toggle-policy', $kurator), ['field' => 'require_late_explanation'])
            ->assertOk()
            ->assertJson(['success' => true, 'value' => false]);

        $this->assertFalse($kurator->fresh()->require_late_explanation);
    }

    public function test_shift_worker_requires_shift_late_explanation_breaks_and_early_leave_and_fills_tabel(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:25:00')); // 1-ci smen 10:00 + 15 dəq = 10:15-dən gec

        $branch = $this->createBranch('Sahil', 10);
        $shift = $this->createShift('1-ci Smen', 'S1', '10:00', '19:00', 15);

        $resepsn = WorkerType::where('slug', 'resepsn')->firstOrFail();
        $resepsn->update([
            'select_shift_on_qr' => true,
            'require_late_explanation' => true,
            'require_early_leave_request' => true,
        ]);

        $emp = app(EmployeeService::class)->create([
            'full_name' => 'Əli Məmmədov',
            'phone' => '+994501234567',
            'gender' => 'male',
            'status' => 'active',
            'primary_branch_id' => $branch->id,
            'worker_type_ids' => [$resepsn->id],
            'primary_worker_type_id' => $resepsn->id,
        ]);

        $attWorker = AttendanceWorker::where('portal_worker_id', $emp->id)->firstOrFail();
        $service = app(AttendanceService::class);

        // 1. Smen seçilmədən giriş bloklanmalıdır
        $resNoShift = $service->processAttendance($branch->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-1', 'iPhone', '127.0.0.1', 'Test', 'check_in');
        $this->assertFalse($resNoShift['success']);
        $this->assertSame('shift_required', $resNoShift['reason']);

        // 2. Gecikmə izahatı yazılmadan giriş bloklanmalıdır
        $resNoExp = $service->processAttendance($branch->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-1', 'iPhone', '127.0.0.1', 'Test', 'check_in', $shift->id);
        $this->assertFalse($resNoExp['success']);
        $this->assertSame('late_explanation_required', $resNoExp['reason']);
        $this->assertSame(25, $resNoExp['late_minutes']);

        // 3. İzahatla giriş uğurludur və Tabelə avtomatik yazılır
        $resIn = $service->processAttendance($branch->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-1', 'iPhone', '127.0.0.1', 'Test', 'check_in', $shift->id, 'Yolda tıxac var idi');
        $this->assertTrue($resIn['success']);
        $this->assertSame('check_out', $resIn['next_action']);

        $schedule = EmployeeSchedule::where('employee_id', $emp->id)->whereDate('date', '2026-12-08')->firstOrFail();
        $this->assertSame($shift->id, $schedule->worker_time_type_id);
        $this->assertFalse($schedule->is_edited);

        // 4. Qısa müddətlik filialdan ayrılma (səbəbsiz bloklanır, səbəblə keçir)
        Carbon::setTestNow(Carbon::parse('2026-12-08 14:00:00'));
        $resBreakNoReason = $service->processAttendance($branch->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-1', 'iPhone', '127.0.0.1', 'Test', 'break_out');
        $this->assertFalse($resBreakNoReason['success']);
        $this->assertSame('break_reason_required', $resBreakNoReason['reason']);

        $resBreakOut = $service->processAttendance($branch->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-1', 'iPhone', '127.0.0.1', 'Test', 'break_out', null, 'Nahar fasiləsi');
        $this->assertTrue($resBreakOut['success']);
        $this->assertSame('break_in', $resBreakOut['next_action']);

        // 5. Qayıdış (35 dəqiqə sonra)
        Carbon::setTestNow(Carbon::parse('2026-12-08 14:35:00'));
        $resBreakIn = $service->processAttendance($branch->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-1', 'iPhone', '127.0.0.1', 'Test', 'break_in');
        $this->assertTrue($resBreakIn['success']);
        $this->assertSame(35, $resBreakIn['break_minutes']);
        $this->assertSame('check_out', $resBreakIn['next_action']);

        // 6. Tez çıxma (17:30 — smen 19:00-da bitir) ərizəsiz bloklanır, ərizə ilə keçir
        Carbon::setTestNow(Carbon::parse('2026-12-08 17:30:00'));
        $resEarlyNoReason = $service->processAttendance($branch->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-1', 'iPhone', '127.0.0.1', 'Test', 'check_out');
        $this->assertFalse($resEarlyNoReason['success']);
        $this->assertSame('early_leave_reason_required', $resEarlyNoReason['reason']);

        $resEarlyOk = $service->processAttendance($branch->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-1', 'iPhone', '127.0.0.1', 'Test', 'check_out', null, 'Həkim qəbulu (Kurator icazəli)');
        $this->assertTrue($resEarlyOk['success']);
        $this->assertSame(90, $resEarlyOk['early_leave_minutes']);
        $this->assertSame('check_in', $resEarlyOk['next_action']);

        Carbon::setTestNow();
    }

    public function test_office_worker_uses_fixed_hours_without_shift_selection(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:20:00'));

        $branch = $this->createBranch('Ofis', 99);
        $this->createShift('1-ci Smen', 'S1', '10:00', '19:00', 15);

        $hrType = WorkerType::where('slug', 'hr')->firstOrFail();
        $hrType->update([
            'select_shift_on_qr' => false,
            'require_late_explanation' => false,
        ]);

        $emp = app(EmployeeService::class)->create([
            'full_name' => 'Leyla Ofis',
            'phone' => '+994509998877',
            'gender' => 'female',
            'status' => 'active',
            'primary_branch_id' => $branch->id,
            'worker_type_ids' => [$hrType->id],
            'primary_worker_type_id' => $hrType->id,
            'work_start_time' => '09:00',
            'work_end_time' => '18:00',
            'grace_period_minutes' => 10,
        ]);

        $attWorker = AttendanceWorker::where('portal_worker_id', $emp->id)->firstOrFail();
        $res = app(AttendanceService::class)->processAttendance($branch->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-ofis', 'iPhone', '127.0.0.1', 'Test', 'check_in');

        $this->assertTrue($res['success']);
        $this->assertSame(20, $res['late_minutes']); // 09:00-a görə 20 dəq gecikmə, izahat bağlı olduğu üçün bloklanmadı

        $schedule = EmployeeSchedule::where('employee_id', $emp->id)->whereDate('date', '2026-12-08')->firstOrFail();
        $this->assertNull($schedule->worker_time_type_id);
        $this->assertSame('09:00–18:00', $schedule->status_code);

        Carbon::setTestNow();
    }

    public function test_curator_can_visit_multiple_branches_with_first_checkin_and_last_checkout(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-08 10:30:00'));

        $branch1 = $this->createBranch('Sahil', 10);
        $branch2 = $this->createBranch('28 May', 20);
        $fullShift = $this->createShift('Full', 'Full', '10:00', '22:00', 15);

        $kurator = WorkerType::where('slug', 'kurator')->firstOrFail();
        $kurator->update([
            'select_shift_on_qr' => true,
            'require_late_explanation' => false,
            'require_early_leave_request' => false,
        ]);

        $emp = app(EmployeeService::class)->create([
            'full_name' => 'Simarə Quliyeva',
            'phone' => '+994503332211',
            'gender' => 'female',
            'status' => 'active',
            'primary_branch_id' => $branch1->id,
            'managed_branch_ids' => [$branch2->id],
            'worker_type_ids' => [$kurator->id],
            'primary_worker_type_id' => $kurator->id,
        ]);

        $attWorker = AttendanceWorker::where('portal_worker_id', $emp->id)->firstOrFail();
        $service = app(AttendanceService::class);

        // 1. Filial 1-də ilk giriş (10:30 -> 30 dəq gecikmə qeydə alınır)
        $res1 = $service->processAttendance($branch1->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-kur', 'iPhone', '127.0.0.1', 'Test', 'check_in', $fullShift->id);
        $this->assertTrue($res1['success']);
        $this->assertSame(30, $res1['late_minutes']);

        // 2. Filial 2-də 15:00-da giriş — kurator bloklanmamalıdır və təkrar gecikmə sayılmamalıdır!
        Carbon::setTestNow(Carbon::parse('2026-12-08 15:00:00'));
        $res2 = $service->processAttendance($branch2->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-kur', 'iPhone', '127.0.0.1', 'Test', 'check_in');
        $this->assertTrue($res2['success']);
        $this->assertNull($res2['late_minutes']);

        // 3. Filial 2-də 22:45-də son çıxış (45 dəq gec çıxış / overtime)
        Carbon::setTestNow(Carbon::parse('2026-12-08 22:45:00'));
        $res3 = $service->processAttendance($branch2->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-kur', 'iPhone', '127.0.0.1', 'Test', 'check_out');
        $this->assertTrue($res3['success']);

        $lastOut = AttendanceLog::where('worker_id', $attWorker->id)->where('type', 'check_out')->latest('id')->firstOrFail();
        $this->assertSame(45, $lastOut->overtime_minutes);

        Carbon::setTestNow();
    }

    public function test_tabel_monthly_daily_hr_edit_shows_edited_sign_and_hr_can_review_logs(): void
    {
        $hr = $this->createUserWithRole('HR');
        $branch = $this->createBranch('Axundov', 30);
        $shift = $this->createShift('2-ci Smen', 'S2', '14:00', '23:00', 15);
        $operator = WorkerType::where('slug', 'operator')->firstOrFail();

        $emp = app(EmployeeService::class)->create([
            'full_name' => 'Vaqif Kərimov',
            'phone' => '+994557776655',
            'gender' => 'male',
            'status' => 'active',
            'primary_branch_id' => $branch->id,
            'worker_type_ids' => [$operator->id],
            'primary_worker_type_id' => $operator->id,
        ]);

        // HR xananı redaktə edir -> is_edited = true olur
        $this->actingAs($hr)
            ->postJson(route('tabel.save-cell'), [
                'employee_id' => $emp->id,
                'attendance_branch_id' => $branch->id,
                'date' => '2026-12-05',
                'worker_time_type_id' => $shift->id,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'is_edited' => true]);

        $sched = EmployeeSchedule::where('employee_id', $emp->id)->whereDate('date', '2026-12-05')->firstOrFail();
        $this->assertTrue($sched->is_edited);
        $this->assertSame($hr->id, $sched->edited_by_user_id);

        // Aylıq və Gündəlik Tabel səhifələri problemsiz açılır
        $this->actingAs($hr)
            ->get(route('tabel.index', ['view' => 'monthly', 'branch_id' => $branch->id, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Vaqif Kərimov')
            ->assertSee('edited');

        $this->actingAs($hr)
            ->get(route('tabel.index', ['view' => 'daily', 'branch_id' => $branch->id, 'date' => '2026-12-05']))
            ->assertOk()
            ->assertSee('Vaqif Kərimov')
            ->assertSee('2-ci Smen');

        // HR gecikmə logunu Üzrlü təsdiqləyir
        $attWorker = AttendanceWorker::where('portal_worker_id', $emp->id)->firstOrFail();
        $log = AttendanceLog::create([
            'worker_id' => $attWorker->id,
            'worker_name' => $emp->full_name,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'date' => '2026-12-05',
            'type' => 'check_in',
            'scanned_at' => Carbon::parse('2026-12-05 14:30:00'),
            'late_minutes' => 30,
            'reason' => 'Avtobus gecikdi',
            'hr_review_status' => 'pending',
            'status' => 'success',
        ]);

        $this->actingAs($hr)
            ->patchJson(route('tabel.review-log', $log), ['status' => 'excused'])
            ->assertOk()
            ->assertJson(['success' => true, 'status' => 'excused', 'label' => 'Üzrlü']);

        $this->assertSame('excused', $log->fresh()->hr_review_status);
    }

    public function test_admin_email_always_has_full_access_to_all_modules(): void
    {
        $superAdmin = User::factory()->create(['email' => 'admin@portal.land']);

        $this->actingAs($superAdmin)->get(route('dashboard'))->assertOk();
        $this->actingAs($superAdmin)->get(route('employees.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('worker-types.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('worker-time-types.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('tabel.index'))->assertOk();
    }

    public function test_overnight_checkout_after_midnight_belongs_to_checkin_date(): void
    {
        $hr = $this->createUserWithRole('HR');
        $branch = $this->createBranch('5 Mərtəbə', 50);
        $shift = $this->createShift('2-ci Smen', 'S2', '14:00', '23:00', 15);
        $aktyor = WorkerType::where('slug', 'aktyor')->firstOrFail();

        $emp = app(EmployeeService::class)->create([
            'full_name' => 'Fidan Qaralı',
            'phone' => '+994501119988',
            'gender' => 'female',
            'status' => 'active',
            'primary_branch_id' => $branch->id,
            'worker_type_ids' => [$aktyor->id],
            'primary_worker_type_id' => $aktyor->id,
        ]);

        $attWorker = AttendanceWorker::where('portal_worker_id', $emp->id)->firstOrFail();
        $service = app(AttendanceService::class);

        // Ayın 5-i saat 14:05 giriş
        Carbon::setTestNow(Carbon::parse('2026-12-05 14:05:00'));
        $resIn = $service->processAttendance($branch->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-fid', 'iPhone', '127.0.0.1', 'Test', 'check_in', $shift->id);
        $this->assertTrue($resIn['success']);

        // Ayın 6-sı gecə 02:01 çıxış
        Carbon::setTestNow(Carbon::parse('2026-12-06 02:01:00'));
        $resOut = $service->processAttendance($branch->qr_token, $attWorker->id, null, 40.3777, 49.8920, 'dev-fid', 'iPhone', '127.0.0.1', 'Test', 'check_out');
        $this->assertTrue($resOut['success']);

        // Çıxış logunun date-i ayın 5-inə yazılmalıdır (scanned_at isə 06.12 02:01)
        $outLog = AttendanceLog::where('worker_id', $attWorker->id)->where('type', 'check_out')->firstOrFail();
        $this->assertSame('2026-12-05', $outLog->date->toDateString());
        $this->assertSame('02:01', $outLog->scanned_at->format('H:i'));

        // Ayın 5-nin gündəlik tabelində həm 14:05, həm 02:01 (+1 gün) görünməlidir
        $this->actingAs($hr)
            ->get(route('tabel.index', ['view' => 'daily', 'branch_id' => $branch->id, 'date' => '2026-12-05']))
            ->assertOk()
            ->assertSee('14:05')
            ->assertSee('02:01')
            ->assertSee('+1 gün');

        // Ayın 6-nın gündəlik tabelində isə 02:01 görünməməlidir
        $this->actingAs($hr)
            ->get(route('tabel.index', ['view' => 'daily', 'branch_id' => $branch->id, 'date' => '2026-12-06']))
            ->assertOk()
            ->assertDontSee('02:01');

        Carbon::setTestNow();
    }

    public function test_hr_panel_has_access_only_to_dashboard_attendance_and_hr_modules(): void
    {
        $hr = $this->createUserWithRole('HR');

        // İcazəli bölmələr: Dashboard, Davamiyyət (QR), HR / İşçilər
        $this->actingAs($hr)->get(route('dashboard'))->assertOk();
        $this->actingAs($hr)->get(route('attendance.index'))->assertOk();
        $this->actingAs($hr)->get(route('employees.index'))->assertOk();
        $this->actingAs($hr)->get(route('worker-types.index'))->assertOk();
        $this->actingAs($hr)->get(route('worker-time-types.index'))->assertOk();
        $this->actingAs($hr)->get(route('tabel.index'))->assertOk();

        // Qadağan olunmuş bölmələr: Mühasibatlıq, Xərclər, CRM
        $this->actingAs($hr)->get(route('accounting.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('expenses.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('crm.index'))->assertForbidden();
    }
}
