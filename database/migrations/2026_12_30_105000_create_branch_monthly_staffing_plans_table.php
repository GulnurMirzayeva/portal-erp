<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('branch_monthly_staffing_plans')) {
            Schema::create('branch_monthly_staffing_plans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('attendance_branch_id')
                    ->constrained('attendance_branches')
                    ->cascadeOnDelete();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('month'); // 1..12
                $table->unsignedSmallInteger('planned_headcount');
                $table->string('note', 255)->nullable();
                $table->foreignId('updated_by_user_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamps();

                $table->unique(
                    ['attendance_branch_id', 'year', 'month'],
                    'branch_monthly_staffing_unique'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_monthly_staffing_plans');
    }
};
