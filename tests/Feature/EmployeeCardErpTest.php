<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Services\EmployeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeCardErpTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_supports_erp_profile_fields_and_all_seven_statuses(): void
    {
        $service = app(EmployeeService::class);

        $emp = $service->create([
            'full_name' => 'Əli Məmmədov',
            'father_name' => 'Həsən',
            'photo_path' => 'employees/photos/ali.jpg',
            'personal_tariff' => 35.50,
            'gender' => 'male',
            'status' => Employee::STATUS_ACTIVE,
        ]);

        $this->assertEquals('Həsən', $emp->father_name);
        $this->assertEquals('employees/photos/ali.jpg', $emp->photo_path);
        $this->assertStringContainsString('/storage/employees/photos/ali.jpg', $emp->photo_url);
        $this->assertEquals('35.50', $emp->personal_tariff);
        $this->assertTrue($emp->occupiesStaffSlot());
        $this->assertTrue($emp->canCheckInByQr());

        foreach (Employee::ALL_STATUSES as $status) {
            $emp->update(['status' => $status, 'is_intern' => $status === Employee::STATUS_INTERN]);
            $this->assertNotEmpty($emp->fresh()->status_label);
        }
    }

    public function test_intern_can_scan_qr_but_does_not_occupy_staff_slot(): void
    {
        $service = app(EmployeeService::class);

        $intern = $service->create([
            'full_name' => 'Stajçı İşçi',
            'gender' => 'female',
            'status' => Employee::STATUS_INTERN,
        ]);

        $this->assertTrue($intern->is_intern);
        $this->assertFalse($intern->occupiesStaffSlot());
        $this->assertTrue($intern->canCheckInByQr());
    }

    public function test_vacation_sick_dismissed_and_inactive_employees_cannot_check_in_by_qr(): void
    {
        $blockedStatuses = [
            Employee::STATUS_ON_VACATION,
            Employee::STATUS_SICK_LEAVE,
            Employee::STATUS_DISMISSED,
            Employee::STATUS_INACTIVE,
        ];

        foreach ($blockedStatuses as $status) {
            $emp = Employee::create([
                'first_name' => 'Test',
                'last_name' => ucfirst($status),
                'full_name' => 'Test ' . $status,
                'status' => $status,
            ]);

            $this->assertFalse($emp->canCheckInByQr(), "Status {$status} should block QR check-in");
        }
    }
}
