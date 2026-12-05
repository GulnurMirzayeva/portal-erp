<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'weekly_off_days')) {
                $table->unsignedTinyInteger('weekly_off_days')->default(1)->after('grace_period_minutes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'weekly_off_days')) {
                $table->dropColumn('weekly_off_days');
            }
        });
    }
};
