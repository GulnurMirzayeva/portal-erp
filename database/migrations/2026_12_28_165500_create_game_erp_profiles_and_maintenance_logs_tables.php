<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('game_erp_profiles')) {
            Schema::create('game_erp_profiles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('portal_game_id')->unique();
                $table->foreignId('attendance_branch_id')
                    ->constrained('attendance_branches')
                    ->cascadeOnDelete();

                $table->string('brand', 30)->nullable();
                $table->decimal('area_sqm', 8, 2)->nullable();
                $table->unsignedSmallInteger('rooms_count')->nullable();
                $table->unsignedTinyInteger('fear_level')->nullable();       // 1–5
                $table->unsignedTinyInteger('difficulty_level')->nullable(); // 1–5

                $table->unsignedTinyInteger('scenario_actors_count')->default(1);
                $table->text('scenario_roles')->nullable();
                $table->unsignedTinyInteger('extra_actors_count')->default(0); // TT §2.3 & §3.1: +N

                // active (işləyir), repair (təmirdədir), closed (bağlıdır), preparing (hazırlanır)
                $table->string('status', 20)->default('active');
                $table->date('launched_at')->nullable();

                $table->text('actor_instructions')->nullable();
                $table->text('prep_checklist')->nullable();
                $table->text('props_costume_makeup')->nullable();
                $table->text('tech_electronics')->nullable();
                $table->text('safety_rules')->nullable();

                $table->foreignId('updated_by_user_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamps();

                $table->index(['attendance_branch_id', 'status']);
            });
        }

        if (!Schema::hasTable('game_maintenance_logs')) {
            Schema::create('game_maintenance_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('game_erp_profile_id')
                    ->constrained('game_erp_profiles')
                    ->cascadeOnDelete();
                $table->foreignId('attendance_branch_id')
                    ->constrained('attendance_branches')
                    ->cascadeOnDelete();

                $table->string('type', 20)->default('issue');      // issue | repair
                $table->string('severity', 20)->default('medium'); // low | medium | high | critical
                $table->string('status', 20)->default('open');     // open | in_progress | resolved
                $table->string('title', 255);
                $table->text('description')->nullable();
                $table->text('resolution_note')->nullable();

                $table->foreignId('reported_by_user_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->foreignId('resolved_by_user_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['attendance_branch_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('game_maintenance_logs');
        Schema::dropIfExists('game_erp_profiles');
    }
};
