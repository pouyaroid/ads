<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_ad_syncs', function (Blueprint $t) {
            $t->foreignId('campaign_id')->primary()->constrained('ad_campaigns')->cascadeOnDelete();
            $t->timestamp('synced_at')->nullable();
            $t->timestamp('coverage_end')->nullable();
            $t->timestamp('next_at')->nullable()->index();
            $t->timestamp('completed_seen')->nullable();
            $t->string('destination_kind', 10)->nullable();
            $t->string('phase', 20)->nullable();
            $t->string('error', 60)->nullable();
        });
        Schema::create('telegram_ad_days', function (Blueprint $t) {
            $t->foreignId('campaign_id')->constrained('ad_campaigns')->cascadeOnDelete();
            $t->date('day');
            foreach (['views', 'clicks', 'actions'] as $metric) {
                $t->unsignedBigInteger($metric);
            }
            $t->primary(['campaign_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_ad_days');
        Schema::dropIfExists('telegram_ad_syncs');
    }
};
