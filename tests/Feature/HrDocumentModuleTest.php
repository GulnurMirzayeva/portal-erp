<?php

namespace Tests\Feature;

use App\Models\AttendanceBranch;
use App\Models\AttendanceLog;
use App\Models\AttendanceWorker;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\HrDocument;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrDocumentModuleTest extends TestCase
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

    public function test_vacation_syncs_to_tabel_deducts_yearly_balance_and_resets_next_year(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 6, 12, 0, 0));

        $emp = Employee::create([
            'first_name' => 'Mahmud',
            'last_name' => 'Abdalla',
            'full_name' => 'Mahmud Abdalla',
            'status' => 'active',
            'annual_vacation_days' => 21,
        ]);

        // 0. Qalıq balansdan artıq (31 gün > 21 gün) ödənişli məzuniyyət bloklanmalıdır
        $this->actingAs($this->hrUser)
            ->post(route('hr-documents.store'), [
                'employee_id' => $emp->id,
                'type' => HrDocument::TYPE_VACATION,
                'sub_type' => 'annual_vacation',
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
                'status' => HrDocument::STATUS_APPROVED,
            ])
            ->assertSessionHasErrors('end_date');

        $this->assertSame(0, HrDocument::count());

        // 1. HR 3 günlük ödənişli əmək məzuniyyəti əlavə edir (Təsdiqləndi)
        $this->actingAs($this->hrUser)
            ->post(route('hr-documents.store'), [
                'employee_id' => $emp->id,
                'type' => HrDocument::TYPE_VACATION,
                'sub_type' => 'annual_vacation',
                'start_date' => '2026-12-10',
                'end_date' => '2026-12-12',
                'description' => 'İllik məzuniyyət',
                'status' => HrDocument::STATUS_APPROVED,
            ])
            ->assertRedirect(route('hr-documents.index', ['type' => 'vacation']));

        $doc = HrDocument::firstOrFail();
        $this->assertSame(3, $doc->days_count);
        $this->assertTrue($doc->synced_to_tabel);

        // Tabeldə 3 günün hamısı avtomatik yaranmalıdır
        $this->assertSame(3, EmployeeSchedule::where('employee_id', $emp->id)->count());

        // 2026 balansı: 21 - 3 = 18 qalıb; 2027-də avtomatik 21 qalır
        $bal2026 = $emp->getVacationBalance(2026);
        $this->assertSame(3, $bal2026['used']);
        $this->assertSame(18, $bal2026['remaining']);

        $bal2027 = $emp->getVacationBalance(2027);
        $this->assertSame(0, $bal2027['used']);
        $this->assertSame(21, $bal2027['remaining']);

        // 2. Öz hesabına məzuniyyət ödənişli balansdan çıxılmamalıdır
        $this->actingAs($this->hrUser)
            ->post(route('hr-documents.store'), [
                'employee_id' => $emp->id,
                'type' => HrDocument::TYPE_VACATION,
                'sub_type' => 'unpaid_vacation',
                'start_date' => '2026-12-20',
                'end_date' => '2026-12-21',
                'status' => HrDocument::STATUS_APPROVED,
            ])
            ->assertRedirect();

        $this->assertSame(18, $emp->getVacationBalance(2026)['remaining']);

        // 3. İşçi profilində balans və sənəd görünməlidir
        $this->actingAs($this->hrUser)
            ->get(route('employees.show', $emp))
            ->assertOk()
            ->assertSee('18 / 21 gün qalıb')
            ->assertSee('Əmək məzuniyyəti');

        // 4. Sənəd rədd edildikdə Tabel qeydləri geri alınmalı və balans bərpa olunmalıdır
        $this->actingAs($this->hrUser)
            ->patch(route('hr-documents.review', $doc), ['status' => HrDocument::STATUS_REJECTED])
            ->assertRedirect();

        $this->assertSame(21, $emp->getVacationBalance(2026)['remaining']);
        $this->assertSame(2, EmployeeSchedule::where('employee_id', $emp->id)->count()); // yalnız 20-21 qalır

        Carbon::setTestNow();
    }

    public function test_qr_explanations_appear_automatically_and_director_is_read_only(): void
    {
        $branch = AttendanceBranch::create([
            'name' => '28 Mall Filialı',
            'slug' => '28-mall',
            'qr_token' => 'tok-doc-28',
            'is_active' => true,
        ]);

        $emp = Employee::create([
            'first_name' => 'Aytən',
            'last_name' => 'Abışova',
            'full_name' => 'Aytən Abışova',
            'status' => 'active',
        ]);

        $attWorker = AttendanceWorker::create([
            'portal_worker_id' => $emp->id,
            'attendance_branch_id' => $branch->id,
            'name' => $emp->full_name,
            'pin_code' => '1234',
            'is_active' => true,
        ]);

        AttendanceLog::create([
            'worker_id' => $attWorker->id,
            'worker_name' => $emp->full_name,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'date' => '2026-12-06',
            'type' => 'check_in',
            'scanned_at' => '2026-12-06 12:30:00',
            'late_minutes' => 30,
            'reason' => 'Tıxac səbəbindən gecikdim',
            'status' => 'success',
        ]);

        // Direktor baxa bilər, QR izahatı avtomatik görünür, amma əlavə edə bilməz (403)
        $this->actingAs($this->directorUser)
            ->get(route('hr-documents.index', ['type' => 'explanation']))
            ->assertOk()
            ->assertSee('Tıxac səbəbindən gecikdim')
            ->assertDontSee('Yeni İzahat Əlavə Et');

        $this->actingAs($this->directorUser)
            ->post(route('hr-documents.store'), [
                'employee_id' => $emp->id,
                'type' => HrDocument::TYPE_EXPLANATION,
                'start_date' => '2026-12-06',
            ])
            ->assertForbidden();
    }

    public function test_approved_hourly_leave_appears_on_profile_and_tabel_without_overwriting_shift(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 6, 15, 0, 0));

        $branch = AttendanceBranch::create([
            'name' => 'Axundov Filialı',
            'slug' => 'axundov',
            'qr_token' => 'tok-hl-ax',
            'is_active' => true,
        ]);

        $emp = Employee::create([
            'first_name' => 'Nigar',
            'last_name' => 'Alizadə',
            'full_name' => 'Nigar Alizadə',
            'status' => 'active',
        ]);
        $emp->branches()->attach($branch->id, ['is_primary' => true]);

        $this->actingAs($this->hrUser)
            ->post(route('hr-documents.store'), [
                'employee_id' => $emp->id,
                'type' => HrDocument::TYPE_LEAVE,
                'sub_type' => 'hourly_leave',
                'start_date' => '2026-12-06',
                'hours_count' => 2,
                'description' => 'Həkim müayinəsi',
                'status' => HrDocument::STATUS_APPROVED,
            ])
            ->assertRedirect(route('hr-documents.index', ['type' => 'leave']));

        // Saatlıq icazə bütün günü İcazəli kimi Tabelə yazmamalıdır
        $this->assertSame(0, EmployeeSchedule::where('employee_id', $emp->id)->count());

        // İşçi profilində ayrıca "2 saat icazəli" görünməlidir
        $this->actingAs($this->hrUser)
            ->get(route('employees.show', ['employee' => $emp, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('2 saat icazəli');

        // Aylıq və Gündəlik Tabeldə də görünməlidir
        $this->actingAs($this->hrUser)
            ->get(route('tabel.index', ['view' => 'monthly', 'branch_id' => $branch->id, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('2s icazə');

        $this->actingAs($this->hrUser)
            ->get(route('tabel.index', ['view' => 'daily', 'branch_id' => $branch->id, 'date' => '2026-12-06']))
            ->assertOk()
            ->assertSee('Saatlıq icazə: 2 saat')
            ->assertSee('Həkim müayinəsi');

        Carbon::setTestNow();
    }
}
