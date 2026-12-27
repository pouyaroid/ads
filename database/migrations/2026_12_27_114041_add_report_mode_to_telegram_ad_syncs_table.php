<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telegram_ad_syncs', function (Blueprint $table) {
            $table->string('report_mode', 12)->default('auto');
            $table->timestamp('manual_saved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('telegram_ad_syncs', function (Blueprint $table) {
            $table->dropColumn(['report_mode', 'manual_saved_at']);
        });
    }
};
