<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_text_optimizer_usage', function (Blueprint $table) {
            $table->foreignId('telegram_user_id')->constrained('telegram_users')->cascadeOnDelete();
            $table->date('usage_date');
            $table->unsignedTinyInteger('request_count')->default(0);
            $table->primary(['telegram_user_id', 'usage_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_text_optimizer_usage');
    }
};
