<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm_traffic_statistics', function (Blueprint $table) {
            $table->timestamp('manual_saved_at')->nullable()->after('updated_by');
        });
    }

    public function down(): void
    {
        Schema::table('crm_traffic_statistics', function (Blueprint $table) {
            $table->dropColumn('manual_saved_at');
        });
    }
};
