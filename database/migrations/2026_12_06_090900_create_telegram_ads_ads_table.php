<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_ads_ads', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ad_campaign_id')
                ->unique()
                ->constrained('ad_campaigns')
                ->cascadeOnDelete();

            $table->string('telegram_ad_id', 100)->nullable()->unique();

            $table->string('placement', 30);

            $table->string('status', 50)->default('not_created');

            $table->decimal('cpm', 20, 8)->nullable();

            $table->json('api_response')->nullable();

            $table->text('last_error')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_ads_ads');
    }
};

