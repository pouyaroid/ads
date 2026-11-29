<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ad_campaigns', function (Blueprint $table) {
            $table->unsignedBigInteger('budget')
                ->default(0)
                ->after('destination_url');
        });

        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->foreignId('ad_campaign_id')
                ->nullable()
                ->after('deposit_request_id')
                ->constrained('ad_campaigns')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ad_campaign_id');
        });

        Schema::table('ad_campaigns', function (Blueprint $table) {
            $table->dropColumn('budget');
        });
    }
};

