<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('worker_time_types', function (Blueprint $table) {
            $table->string('weekend_start_time', 5)->nullable()->after('end_time');
            $table->string('weekend_end_time', 5)->nullable()->after('weekend_start_time');
            $table->string('holiday_start_time', 5)->nullable()->after('weekend_end_time');
            $table->string('holiday_end_time', 5)->nullable()->after('holiday_start_time');
        });
    }

    public function down(): void
    {
        Schema::table('worker_time_types', function (Blueprint $table) {
            $table->dropColumn([
                'weekend_start_time',
                'weekend_end_time',
                'holiday_start_time',
                'holiday_end_time',
            ]);
        });
    }
};
