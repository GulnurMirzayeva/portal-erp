<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Vəzifələrə (worker_types) dinamik QR/izahat/ərizə açarları
        Schema::table('worker_types', function (Blueprint $table) {
            $table->boolean('select_shift_on_qr')->default(true)->after('can_substitute');
            $table->boolean('require_late_explanation')->default(false)->after('select_shift_on_qr');
            $table->boolean('require_early_leave_request')->default(false)->after('require_late_explanation');
        });

        // Ofis vəzifələri üçün defolt olaraq smen seçimi söndürülür (sabit iş saatı)
        DB::table('worker_types')
            ->where('scope', 'office')
            ->update(['select_shift_on_qr' => false]);

        // 2. İşçilərə (employees) sabit iş saatları (xüsusilə ofis / smensiz işçilər üçün)
        Schema::table('employees', function (Blueprint $table) {
            $table->string('work_start_time', 5)->nullable()->after('requires_qr');
            $table->string('work_end_time', 5)->nullable()->after('work_start_time');
            $table->unsignedSmallInteger('grace_period_minutes')->nullable()->after('work_end_time');
        });

        // 3. Davamiyyət loglarına smen, izahat/ərizə, fasilə və HR təsdiqi sahələri
        Schema::table('attendance_logs', function (Blueprint $table) {
            $table->foreignId('worker_time_type_id')
                ->nullable()
                ->after('branch_name')
                ->constrained('worker_time_types')
                ->nullOnDelete();
            $table->unsignedInteger('early_leave_minutes')->nullable()->after('late_minutes');
            $table->unsignedInteger('overtime_minutes')->nullable()->after('early_leave_minutes');
            $table->unsignedInteger('break_minutes')->nullable()->after('overtime_minutes');
            $table->text('reason')->nullable()->after('rejection_details');
            $table->string('hr_review_status', 20)->nullable()->after('reason'); // pending | excused | unexcused
            $table->unsignedBigInteger('hr_reviewed_by_user_id')->nullable()->after('hr_review_status');
            $table->timestamp('hr_reviewed_at')->nullable()->after('hr_reviewed_by_user_id');
            $table->string('hr_review_note', 255)->nullable()->after('hr_reviewed_at');
        });

        // 4. Aylıq və Gündəlik Tabel cədvəli (employee_schedules)
        Schema::create('employee_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('attendance_branch_id')
                ->nullable()
                ->constrained('attendance_branches')
                ->nullOnDelete();
            $table->date('date')->index();
            $table->foreignId('worker_time_type_id')
                ->nullable()
                ->constrained('worker_time_types')
                ->nullOnDelete();
            $table->string('status_code', 30)->nullable(); // Məs: Off, İşdə (sabit saatlı üçün)
            $table->string('source', 20)->default('auto'); // auto | manual
            $table->boolean('is_edited')->default(false);
            $table->unsignedBigInteger('edited_by_user_id')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'date']);
            $table->index(['attendance_branch_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_schedules');

        Schema::table('attendance_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('worker_time_type_id');
            $table->dropColumn([
                'early_leave_minutes',
                'overtime_minutes',
                'break_minutes',
                'reason',
                'hr_review_status',
                'hr_reviewed_by_user_id',
                'hr_reviewed_at',
                'hr_review_note',
            ]);
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['work_start_time', 'work_end_time', 'grace_period_minutes']);
        });

        Schema::table('worker_types', function (Blueprint $table) {
            $table->dropColumn([
                'select_shift_on_qr',
                'require_late_explanation',
                'require_early_leave_request',
            ]);
        });
    }
};
