<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'annual_vacation_days')) {
                $table->unsignedSmallInteger('annual_vacation_days')->default(21)->after('weekly_off_days');
            }
        });

        if (!Schema::hasTable('hr_documents')) {
            Schema::create('hr_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('type', 30)->index(); // explanation, application, leave, vacation
                $table->string('sub_type', 60)->nullable();
                $table->string('title', 200)->nullable();
                $table->date('start_date')->index();
                $table->date('end_date')->nullable();
                $table->unsignedSmallInteger('days_count')->default(1);
                $table->decimal('hours_count', 4, 1)->nullable();
                $table->text('description')->nullable();
                $table->string('file_path', 500)->nullable();
                $table->string('file_original_name', 255)->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending, approved, rejected
                $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_note', 500)->nullable();
                $table->boolean('synced_to_tabel')->default(false);
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['employee_id', 'type', 'status']);
                $table->index(['type', 'start_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_documents');

        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'annual_vacation_days')) {
                $table->dropColumn('annual_vacation_days');
            }
        });
    }
};
