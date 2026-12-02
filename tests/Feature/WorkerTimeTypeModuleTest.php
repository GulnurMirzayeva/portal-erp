<?php

namespace Tests\Feature;

use App\Models\AttendanceBranch;
use App\Models\User;
use App\Models\WorkerTimeType;
use App\Services\WorkerTimeTypeService;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkerTimeTypeModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);
    }

    private function createUserWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->assignRole($roleName);
        return $user;
    }

    private function createBranch(string $name, int $portalBranchId = 1): AttendanceBranch
    {
        return AttendanceBranch::create([
            'portal_branch_id' => $portalBranchId,
            'name' => $name,
            'slug' => Str::slug($name),
            'qr_token' => Str::random(24),
            'is_active' => true,
        ]);
    }

    public function test_admin_can_create_timed_global_and_overnight_shift(): void
    {
        $admin = $this->createUserWithRole('Admin');

        $response = $this->actingAs($admin)->post(route('worker-time-types.store'), [
            'name' => 'Gecə Növbəsi',
            'short_code' => 'GN',
            'attendance_branch_id' => '',
            'has_time' => '1',
            'start_time' => '22:00',
            'end_time' => '06:00',
            'grace_period_minutes' => '10',
            'is_working_day' => '1',
            'is_paid' => '1',
            'badge_color' => '#7c3aed',
            'sort_order' => '35',
            'is_active' => '1',
            'description' => 'Gecə növbəsi qrafiki',
        ]);

        $response->assertRedirect(route('worker-time-types.index'));

        $type = WorkerTimeType::where('name', 'Gecə Növbəsi')->firstOrFail();
        $this->assertNull($type->attendance_branch_id);
        $this->assertTrue($type->has_time);
        $this->assertSame('22:00', $type->start_time);
        $this->assertSame('06:00', $type->end_time);
        $this->assertSame(10, $type->grace_period_minutes);
        $this->assertSame('22:00 – 06:00', $type->time_range);
        $this->assertTrue($type->isOvernightShift());
        $this->assertSame(480, $type->duration_minutes);
        $this->assertSame('8 saat', $type->duration_label);
        $this->assertSame('Bütün filiallar', $type->branch_scope_label);
    }

    public function test_admin_can_create_untimed_status_and_times_are_cleared(): void
    {
        $admin = $this->createUserWithRole('Admin');

        $response = $this->actingAs($admin)->post(route('worker-time-types.store'), [
            'name' => 'Ödənişsiz İcazə',
            'short_code' => 'Öİ',
            'has_time' => '0',
            'start_time' => '10:00', // göndərilsə belə saatsız olduğu üçün null olmalıdır
            'end_time' => '19:00',
            'grace_period_minutes' => '15',
            'is_working_day' => '0',
            'is_paid' => '0',
            'badge_color' => '#d97706',
            'sort_order' => '65',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('worker-time-types.index'));

        $type = WorkerTimeType::where('name', 'Ödənişsiz İcazə')->firstOrFail();
        $this->assertFalse($type->has_time);
        $this->assertNull($type->start_time);
        $this->assertNull($type->end_time);
        $this->assertNull($type->grace_period_minutes);
        $this->assertNull($type->time_range);
        $this->assertNull($type->duration_minutes);
        $this->assertFalse($type->is_working_day);
        $this->assertFalse($type->is_paid);
    }

    public function test_timed_type_requires_valid_start_and_end_time(): void
    {
        $admin = $this->createUserWithRole('Admin');

        $response = $this->actingAs($admin)->post(route('worker-time-types.store'), [
            'name' => 'Səhv Smen',
            'short_code' => 'SS',
            'has_time' => '1',
            'start_time' => '',
            'end_time' => '',
            'sort_order' => '10',
        ]);

        $response->assertSessionHasErrors(['start_time', 'end_time']);
    }

    public function test_same_name_allowed_for_different_branches_and_effective_resolution_overrides_global(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $mall = $this->createBranch('28 Mall', 10);
        $sahil = $this->createBranch('Sahil', 20);

        // 1. Qlobal 1-ci Smen (10:00-19:00)
        $this->actingAs($admin)->post(route('worker-time-types.store'), [
            'name' => '1-ci Smen',
            'short_code' => 'S1',
            'attendance_branch_id' => '',
            'has_time' => '1',
            'start_time' => '10:00',
            'end_time' => '19:00',
            'grace_period_minutes' => '15',
            'is_working_day' => '1',
            'is_paid' => '1',
            'sort_order' => '10',
            'is_active' => '1',
        ])->assertRedirect(route('worker-time-types.index'));

        // Eyni qlobal ad təkrarlanmamalıdır
        $this->actingAs($admin)->post(route('worker-time-types.store'), [
            'name' => '1-ci Smen',
            'short_code' => 'S1',
            'attendance_branch_id' => '',
            'has_time' => '1',
            'start_time' => '11:00',
            'end_time' => '20:00',
            'sort_order' => '10',
        ])->assertSessionHasErrors(['name']);

        // 2. 28 Mall üçün xüsusi 1-ci Smen (12:00-21:00) — icazə verilməlidir
        $this->actingAs($admin)->post(route('worker-time-types.store'), [
            'name' => '1-ci Smen',
            'short_code' => 'S1',
            'attendance_branch_id' => $mall->id,
            'has_time' => '1',
            'start_time' => '12:00',
            'end_time' => '21:00',
            'grace_period_minutes' => '10',
            'is_working_day' => '1',
            'is_paid' => '1',
            'sort_order' => '10',
            'is_active' => '1',
        ])->assertRedirect(route('worker-time-types.index'));

        // 3. Qlobal Off statusu
        $this->actingAs($admin)->post(route('worker-time-types.store'), [
            'name' => 'Off',
            'short_code' => 'Off',
            'has_time' => '0',
            'is_working_day' => '0',
            'is_paid' => '0',
            'sort_order' => '40',
            'is_active' => '1',
        ])->assertRedirect(route('worker-time-types.index'));

        $service = app(WorkerTimeTypeService::class);

        // 28 Mall üçün 1-ci Smen 12:00-21:00 gəlməlidir (qlobal 10:00-19:00 əvəzlənir) + Off
        $mallTypes = $service->getEffectiveTypesForBranch($mall->id);
        $this->assertCount(2, $mallTypes);
        $mallS1 = $mallTypes->firstWhere('name', '1-ci Smen');
        $this->assertSame('12:00', $mallS1->start_time);
        $this->assertSame($mall->id, $mallS1->attendance_branch_id);

        // Sahil filialı üçün isə qlobal 10:00-19:00 gəlməlidir
        $sahilTypes = $service->getEffectiveTypesForBranch($sahil->id);
        $this->assertCount(2, $sahilTypes);
        $sahilS1 = $sahilTypes->firstWhere('name', '1-ci Smen');
        $this->assertSame('10:00', $sahilS1->start_time);
        $this->assertNull($sahilS1->attendance_branch_id);
    }

    public function test_hr_can_filter_update_toggle_and_delete_worker_time_types(): void
    {
        $hr = $this->createUserWithRole('HR');

        // Manual olaraq 1 saatlı, 1 saatsız tip yaradırıq
        $this->actingAs($hr)->post(route('worker-time-types.store'), [
            'name' => '1-ci Smen',
            'short_code' => 'S1',
            'has_time' => '1',
            'start_time' => '10:00',
            'end_time' => '19:00',
            'grace_period_minutes' => '15',
            'is_working_day' => '1',
            'is_paid' => '1',
            'badge_color' => '#107c41',
            'sort_order' => '10',
            'is_active' => '1',
        ])->assertRedirect(route('worker-time-types.index'));

        $this->actingAs($hr)->post(route('worker-time-types.store'), [
            'name' => 'Off (İstirahət)',
            'short_code' => 'Off',
            'has_time' => '0',
            'is_working_day' => '0',
            'is_paid' => '0',
            'badge_color' => '#64748b',
            'sort_order' => '20',
            'is_active' => '1',
        ])->assertRedirect(route('worker-time-types.index'));

        $this->assertSame(2, WorkerTimeType::count());
        $this->assertSame(1, WorkerTimeType::timed()->count());
        $this->assertSame(1, WorkerTimeType::untimed()->count());

        // Index səhifəsi və filtrlər açılır
        $this->actingAs($hr)
            ->get(route('worker-time-types.index', ['mode' => 'timed']))
            ->assertOk()
            ->assertSee('1-ci Smen')
            ->assertViewHas('timeTypes', fn ($items) => $items->count() === 1 && $items->first()->name === '1-ci Smen');

        $s1 = WorkerTimeType::where('short_code', 'S1')->firstOrFail();

        // Create və Edit formaları problemsiz açılır
        $this->actingAs($hr)->get(route('worker-time-types.create'))->assertOk();
        $this->actingAs($hr)->get(route('worker-time-types.edit', $s1))->assertOk()->assertSee('1-ci Smen');

        // Redaktə
        $this->actingAs($hr)->put(route('worker-time-types.update', $s1), [
            'name' => '1-ci Smen (Yenilənmiş)',
            'short_code' => 'S1',
            'has_time' => '1',
            'start_time' => '09:30',
            'end_time' => '18:30',
            'grace_period_minutes' => '20',
            'is_working_day' => '1',
            'is_paid' => '1',
            'badge_color' => '#107c41',
            'sort_order' => '10',
            'is_active' => '1',
        ])->assertRedirect(route('worker-time-types.index'));

        $s1->refresh();
        $this->assertSame('09:30', $s1->start_time);
        $this->assertSame(20, $s1->grace_period_minutes);

        // Toggle status
        $this->actingAs($hr)
            ->patchJson(route('worker-time-types.toggle', $s1))
            ->assertOk()
            ->assertJson(['success' => true, 'is_active' => false]);

        $this->assertFalse($s1->fresh()->is_active);

        // Delete
        $this->actingAs($hr)
            ->delete(route('worker-time-types.destroy', $s1))
            ->assertRedirect(route('worker-time-types.index'));

        $this->assertSoftDeleted('worker_time_types', ['id' => $s1->id]);
    }

    public function test_director_can_view_but_cannot_modify_worker_time_types(): void
    {
        $director = $this->createUserWithRole('Director');

        $this->actingAs($director)
            ->get(route('worker-time-types.index'))
            ->assertOk();

        $this->actingAs($director)
            ->get(route('worker-time-types.create'))
            ->assertForbidden();

        $this->actingAs($director)
            ->post(route('worker-time-types.store'), [
                'name' => 'Test',
                'short_code' => 'T',
                'has_time' => '0',
                'sort_order' => '10',
            ])
            ->assertForbidden();
    }

    public function test_weekend_and_holiday_schedule_resolution_and_validation(): void
    {
        $admin = $this->createUserWithRole('Admin');

        // Yalnız weekend_start_time göndərilibsə, weekend_end_time tələb olunmalıdır
        $this->actingAs($admin)->post(route('worker-time-types.store'), [
            'name' => 'Full',
            'short_code' => 'Full',
            'has_time' => '1',
            'start_time' => '14:00',
            'end_time' => '23:00',
            'weekend_start_time' => '10:00',
            'weekend_end_time' => '',
            'sort_order' => '10',
        ])->assertSessionHasErrors(['weekend_end_time']);

        // Həftəiçi + Həftəsonu + Bayram saatlı tip
        $this->actingAs($admin)->post(route('worker-time-types.store'), [
            'name' => 'Full',
            'short_code' => 'Full',
            'has_time' => '1',
            'start_time' => '14:00',
            'end_time' => '23:00',
            'weekend_start_time' => '10:00',
            'weekend_end_time' => '23:30',
            'holiday_start_time' => '11:00',
            'holiday_end_time' => '23:30',
            'sort_order' => '10',
            'is_active' => '1',
        ])->assertRedirect(route('worker-time-types.index'));

        $full = WorkerTimeType::where('name', 'Full')->firstOrFail();

        $weekday = Carbon::parse('2026-12-02'); // Çərşənbə
        $weekend = Carbon::parse('2026-12-05'); // Şənbə

        $this->assertSame('14:00', $full->resolveScheduleForDate($weekday, false)['start_time']);
        $this->assertSame('weekday', $full->resolveScheduleForDate($weekday, false)['source']);

        $this->assertSame('10:00', $full->resolveScheduleForDate($weekend, false)['start_time']);
        $this->assertSame('weekend', $full->resolveScheduleForDate($weekend, false)['source']);

        $this->assertSame('11:00', $full->resolveScheduleForDate($weekday, true)['start_time']);
        $this->assertSame('holiday', $full->resolveScheduleForDate($weekday, true)['source']);

        // Bayram saatı boş olarsa, bayram günündə həftəsonu saatına düşməlidir
        $full->update(['holiday_start_time' => null, 'holiday_end_time' => null]);
        $this->assertSame('10:00', $full->resolveScheduleForDate($weekday, true)['start_time']);
        $this->assertSame('holiday_weekend_fallback', $full->resolveScheduleForDate($weekday, true)['source']);
    }
}
