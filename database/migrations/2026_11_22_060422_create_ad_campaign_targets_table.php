<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_campaign_targets', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ad_campaign_id')
                ->constrained('ad_campaigns')
                ->cascadeOnDelete();

            $table->string('target_type', 30)->default('channel');

            $table->string('target_username', 100);

            $table->timestamps();

            $table->unique(
    ['ad_campaign_id', 'target_type', 'target_username'],
    'campaign_targets_unique'
);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_campaign_targets');
    }
};
