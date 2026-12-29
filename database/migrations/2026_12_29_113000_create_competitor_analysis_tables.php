<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitor_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->default(2026)->index();
            $table->string('category', 100)->default('Kvestlər');
            $table->string('company_name', 150);
            $table->string('item_name', 150)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_own')->default(false);
            $table->timestamps();

            $table->index(['year', 'category', 'sort_order']);
        });

        Schema::create('competitor_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competitor_item_id')->constrained('competitor_items')->cascadeOnDelete();
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedTinyInteger('month');
            $table->string('weekday_price', 64)->nullable();
            $table->string('weekend_price', 64)->nullable();
            $table->string('promo_note', 128)->nullable();
            $table->string('weekday_color', 16)->nullable();
            $table->string('weekend_color', 16)->nullable();
            $table->string('promo_color', 16)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['competitor_item_id', 'year', 'month'], 'comp_prices_item_ym_unique');
        });

        Schema::create('competitor_social_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->default(2026)->index();
            $table->string('category', 100)->default('Oyunlar');
            $table->string('company_name', 150);
            $table->string('platform', 50);
            $table->string('profile_url', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_own')->default(false);
            $table->timestamps();

            $table->index(['year', 'category', 'sort_order']);
        });

        Schema::create('competitor_social_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competitor_social_account_id')->constrained('competitor_social_accounts')->cascadeOnDelete();
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedTinyInteger('month');
            $table->string('value', 64)->nullable();
            $table->string('cell_color', 16)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['competitor_social_account_id', 'year', 'month'], 'comp_social_acc_ym_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competitor_social_metrics');
        Schema::dropIfExists('competitor_social_accounts');
        Schema::dropIfExists('competitor_prices');
        Schema::dropIfExists('competitor_items');
    }
};
