<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('staffing_rules')) {
            Schema::create('staffing_rules', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('games_count');
                $table->unsignedTinyInteger('actors_per_shift');
                $table->unsignedTinyInteger('receptionists_per_shift');
                $table->unsignedTinyInteger('admins_per_branch')->default(1);
                $table->date('effective_from');
                $table->foreignId('created_by_user_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->string('note', 255)->nullable();
                $table->timestamps();

                $table->index(['games_count', 'effective_from'], 'staffing_rules_games_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('staffing_rules');
    }
};
