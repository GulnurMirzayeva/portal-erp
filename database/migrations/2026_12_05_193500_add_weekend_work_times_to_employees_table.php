<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'weekend_work_start_time')) {
                $table->string('weekend_work_start_time', 5)->nullable()->after('work_end_time');
            }
            if (!Schema::hasColumn('employees', 'weekend_work_end_time')) {
                $table->string('weekend_work_end_time', 5)->nullable()->after('weekend_work_start_time');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $cols = array_filter(
                ['weekend_work_start_time', 'weekend_work_end_time'],
                fn ($c) => Schema::hasColumn('employees', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
