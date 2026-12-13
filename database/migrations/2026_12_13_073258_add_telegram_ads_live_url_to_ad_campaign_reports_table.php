<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ad_campaign_reports', function (Blueprint $table) {
            $table->string('telegram_ads_live_url', 2048)
                ->nullable()
                ->after('cvr');
        });
    }

    public function down(): void
    {
        Schema::table('ad_campaign_reports', function (Blueprint $table) {
            $table->dropColumn('telegram_ads_live_url');
        });
    }
};
