<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_branches', function (Blueprint $table) {
            if (!Schema::hasColumn('attendance_branches', 'brand')) {
                $table->string('brand', 30)->default('portal_games')->after('slug');
            }
            if (!Schema::hasColumn('attendance_branches', 'cover_image')) {
                $table->string('cover_image', 500)->nullable()->after('brand');
            }
            if (!Schema::hasColumn('attendance_branches', 'address')) {
                $table->string('address', 500)->nullable()->after('cover_image');
            }
            if (!Schema::hasColumn('attendance_branches', 'phone')) {
                $table->string('phone', 50)->nullable()->after('address');
            }
            if (!Schema::hasColumn('attendance_branches', 'area_sqm')) {
                $table->decimal('area_sqm', 8, 2)->nullable()->after('phone');
            }
            if (!Schema::hasColumn('attendance_branches', 'opened_at')) {
                $table->date('opened_at')->nullable()->after('area_sqm');
            }
            if (!Schema::hasColumn('attendance_branches', 'status')) {
                $table->string('status', 30)->default('active')->after('opened_at');
            }
            if (!Schema::hasColumn('attendance_branches', 'shift_boundary_time')) {
                $table->string('shift_boundary_time', 5)->default('17:00')->after('work_time_weekend_end');
            }
            if (!Schema::hasColumn('attendance_branches', 'hr_user_id')) {
                $table->foreignId('hr_user_id')->nullable()->after('shift_boundary_time')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('attendance_branches', 'curator_employee_id')) {
                $table->foreignId('curator_employee_id')->nullable()->after('hr_user_id')->constrained('employees')->nullOnDelete();
            }
            if (!Schema::hasColumn('attendance_branches', 'admin_employee_id')) {
                $table->foreignId('admin_employee_id')->nullable()->after('curator_employee_id')->constrained('employees')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('attendance_branches', function (Blueprint $table) {
            foreach (['hr_user_id', 'curator_employee_id', 'admin_employee_id'] as $fk) {
                if (Schema::hasColumn('attendance_branches', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }

            $cols = array_filter(
                ['brand', 'cover_image', 'address', 'phone', 'area_sqm', 'opened_at', 'status', 'shift_boundary_time'],
                fn (string $c) => Schema::hasColumn('attendance_branches', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
