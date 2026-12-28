<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'father_name')) {
                $table->string('father_name', 100)->nullable()->after('last_name');
            }

            if (!Schema::hasColumn('employees', 'photo_path')) {
                $table->string('photo_path', 255)->nullable()->after('father_name');
            }

            if (!Schema::hasColumn('employees', 'personal_tariff')) {
                $table->decimal('personal_tariff', 10, 2)->nullable()->after('annual_vacation_days');
            }

            // Köhnə enum('active','inactive','dismissed') məhdudiyyətini 7 TT statusu üçün string-ə çeviririk
            $table->string('status', 30)->default('active')->change();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $cols = array_filter(
                ['father_name', 'photo_path', 'personal_tariff'],
                fn (string $col) => Schema::hasColumn('employees', $col)
            );

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
