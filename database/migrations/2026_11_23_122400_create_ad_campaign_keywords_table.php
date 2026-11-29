<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_campaign_keywords', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ad_campaign_id')
                ->constrained('ad_campaigns')
                ->cascadeOnDelete();

            $table->string('keyword', 255);

            $table->timestamps();

            $table->unique([
                'ad_campaign_id',
                'keyword',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_campaign_keywords');
    }
};
