<?php

namespace Tests\Feature;

use App\Models\AttendanceBranch;
use App\Models\AttendanceLog;
use App\Models\AttendanceWorker;
use App\Models\Employee;
use App\Services\EmployeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeAttendanceSyncByWorkerIdTest extends TestCase
{
    use RefreshDatabase;

    private function createBranch(string $name = 'Filial 13'): AttendanceBranch
    {
        return AttendanceBranch::create([
            'portal_branch_id' => 13,
            'name' => $name,
            'slug' => 'filial-13-' . uniqid(),
            'qr_token' => 'tok_' . uniqid(),
            'latitude' => 40.4093,
            'longitude' => 49.8671,
            'radius_meters' => 300,
            'is_active' => true,
        ]);
    }

    public function test_employees_with_same_phone_each_get_their_own_qr_worker_by_worker_id(): void
    {
        $branch = $this->createBranch();
        $service = app(EmployeeService::class);

        $emp1 = $service->create([
            'full_name' => 'Cəfərova Zarina',
            'phone' => '+994993029709',
            'primary_branch_id' => $branch->id,
            'status' => 'active',
        ]);

        $emp2 = $service->create([
            'full_name' => 'Ali Necefov',
            'phone' => '+994993029709',
            'primary_branch_id' => $branch->id,
            'status' => 'active',
        ]);

        $this->assertNotSame($emp1->id, $emp2->id);
        $this->assertSame($emp1->id, $emp1->portal_worker_id);
        $this->assertSame($emp2->id, $emp2->portal_worker_id);

        $this->assertSame(
            2,
            AttendanceWorker::where('attendance_branch_id', $branch->id)
                ->where('is_active', true)
                ->count()
        );

        $aw1 = AttendanceWorker::where('portal_worker_id', $emp1->portal_worker_id)->first();
        $aw2 = AttendanceWorker::where('portal_worker_id', $emp2->portal_worker_id)->first();

        $this->assertNotNull($aw1);
        $this->assertNotNull($aw2);
        $this->assertSame('Cəfərova Zarina', $aw1->name);
        $this->assertSame('Ali Necefov', $aw2->name);

        // QR skan səhifəsində hər ikisi görünməlidir
        $resp = $this->get(route('attendance.scan', ['token' => $branch->qr_token]));
        $resp->assertOk()
            ->assertSee('Cəfərova Zarina')
            ->assertSee('Ali Necefov');
    }

    public function test_deleting_employee_with_shared_phone_does_not_deactivate_other_worker(): void
    {
        $branch = $this->createBranch();
        $service = app(EmployeeService::class);

        $emp1 = $service->create([
            'full_name' => 'Səbinə Babayeva',
            'phone' => '+994555555555',
            'primary_branch_id' => $branch->id,
            'status' => 'active',
        ]);

        $emp2 = $service->create([
            'full_name' => 'Maqsud Quliyev',
            'phone' => '+994555555555',
            'primary_branch_id' => $branch->id,
            'status' => 'active',
        ]);

        $service->delete($emp1);

        $aw1 = AttendanceWorker::where('portal_worker_id', $emp1->portal_worker_id)->first();
        $aw2 = AttendanceWorker::where('portal_worker_id', $emp2->portal_worker_id)->first();

        $this->assertFalse($aw1->is_active);
        $this->assertTrue($aw2->is_active);
    }

    public function test_updating_employee_preserves_existing_qr_device_uuid_and_isolates_checkin_status(): void
    {
        $branch = $this->createBranch();
        $service = app(EmployeeService::class);

        $emp1 = $service->create([
            'full_name' => 'Əliyeva Zülfiyyə',
            'phone' => '+994778880222',
            'primary_branch_id' => $branch->id,
            'status' => 'active',
        ]);

        $emp2 = $service->create([
            'full_name' => 'Natiq Əsədov',
            'phone' => '+994778880222',
            'primary_branch_id' => $branch->id,
            'status' => 'active',
        ]);

        $aw1 = AttendanceWorker::where('portal_worker_id', $emp1->portal_worker_id)->firstOrFail();
        $aw1->update(['registered_device_uuid' => 'dev_zulfiyye_123']);

        // İşçinin məlumatı yenilənəndə QR cihaz bağlaması itməməlidir
        $service->update($emp1, [
            'full_name' => 'Əliyeva Zülfiyyə',
            'phone' => '+994778880222',
            'primary_branch_id' => $branch->id,
            'status' => 'active',
        ]);

        $this->assertSame('dev_zulfiyye_123', $aw1->fresh()->registered_device_uuid);

        // Yalnız emp1 giriş edibsə, eyni telefonlu emp2 açıq girişdə görünməməlidir
        AttendanceLog::create([
            'worker_id' => $aw1->id,
            'worker_name' => $aw1->name,
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'date' => now()->toDateString(),
            'type' => 'check_in',
            'scanned_at' => now(),
            'status' => 'success',
            'is_violation' => false,
        ]);

        $this->assertNotNull($emp1->currentCheckInLog());
        $this->assertNull($emp2->currentCheckInLog());
    }
}
