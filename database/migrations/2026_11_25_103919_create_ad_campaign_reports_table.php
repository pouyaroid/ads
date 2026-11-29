<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_campaign_reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('campaign_id')
                ->unique()
                ->constrained('ad_campaigns')
                ->cascadeOnDelete();

            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->unsignedBigInteger('actions')->default(0);

            $table->decimal('cvr', 8, 2)->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_campaign_reports');
    }
};

