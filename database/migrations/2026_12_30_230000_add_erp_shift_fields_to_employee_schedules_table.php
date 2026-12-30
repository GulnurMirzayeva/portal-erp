<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_schedules', function (Blueprint $table) {
            if (!Schema::hasColumn('employee_schedules', 'shift_number')) {
                // 1 = 1-ci növbə, 2 = 2-ci növbə, 3 = ikiqat (1+2), null = istirahət/Off
                $table->unsignedTinyInteger('shift_number')->nullable()->after('worker_time_type_id');
            }
            if (!Schema::hasColumn('employee_schedules', 'role_slot')) {
                // actor | reception
                $table->string('role_slot', 20)->nullable()->after('shift_number');
            }
            if (!Schema::hasColumn('employee_schedules', 'is_branch_admin')) {
                $table->boolean('is_branch_admin')->default(false)->after('role_slot');
            }
            if (!Schema::hasColumn('employee_schedules', 'is_substitution')) {
                $table->boolean('is_substitution')->default(false)->after('is_branch_admin');
            }
            if (!Schema::hasColumn('employee_schedules', 'is_double_shift')) {
                $table->boolean('is_double_shift')->default(false)->after('is_substitution');
            }
            if (!Schema::hasColumn('employee_schedules', 'approval_status')) {
                $table->string('approval_status', 20)->default('approved')->after('is_double_shift');
            }
            if (!Schema::hasColumn('employee_schedules', 'approved_by_user_id')) {
                $table->foreignId('approved_by_user_id')
                    ->nullable()
                    ->after('approval_status')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('employee_schedules', function (Blueprint $table) {
            if (Schema::hasColumn('employee_schedules', 'approved_by_user_id')) {
                $table->dropConstrainedForeignId('approved_by_user_id');
            }
            $cols = array_filter(
                ['shift_number', 'role_slot', 'is_branch_admin', 'is_substitution', 'is_double_shift', 'approval_status'],
                fn (string $c) => Schema::hasColumn('employee_schedules', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
