<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * İş vaxtı və smen tipləri (Work Time Types) cədvəlini yaradır.
     * Həm saatlı smenləri (1-ci smen, 2-ci smen, Full), həm də saatsız tabel statuslarını
     * (Off, Məzuniyyət, İcazəli, Xəstəlik) filial əsaslı və ya qlobal şəkildə dəstəkləyir.
     */
    public function up(): void
    {
        Schema::create('worker_time_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('short_code', 30);
            $table->string('slug', 160)->unique();
            $table->foreignId('attendance_branch_id')
                ->nullable()
                ->constrained('attendance_branches')
                ->nullOnDelete();

            // Saatlı (smen) və ya saatsız (Off / Məzuniyyət / İcazəli) rejimi
            $table->boolean('has_time')->default(true);
            $table->string('start_time', 5)->nullable(); // HH:MM (məs: 10:00)
            $table->string('end_time', 5)->nullable();   // HH:MM (məs: 19:00)
            $table->unsignedSmallInteger('grace_period_minutes')->nullable(); // Gecikmə bağışlama dəqiqəsi

            // Tabel və maaş davranış bayraqları
            $table->boolean('is_working_day')->default(true);
            $table->boolean('is_paid')->default(true);

            // Vizual və sıralama parametrləri
            $table->string('badge_color', 20)->default('#107c41');
            $table->unsignedSmallInteger('sort_order')->default(10);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();

            $table->softDeletes();
            $table->timestamps();

            $table->index(['attendance_branch_id', 'is_active']);
            $table->index(['has_time', 'is_active']);
            $table->index('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('worker_time_types');
    }
};
