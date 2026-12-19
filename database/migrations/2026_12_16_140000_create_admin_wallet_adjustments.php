<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_wallet_adjustments', function (Blueprint $t) {
            $t->id();
            $t->string('token', 32)->unique();
            $t->unsignedBigInteger('admin_id');
            $t->unsignedBigInteger('telegram_user_id');
            $t->unsignedBigInteger('recipient_id');
            $t->unsignedBigInteger('prompt_id')->nullable();
            $t->unique(['admin_id', 'prompt_id']);
            $t->string('direction', 10);
            $t->string('status', 12)->default('draft');
            $t->unsignedBigInteger('amount')->nullable();
            $t->string('reason', 160)->nullable();
            $t->unsignedBigInteger('balance_before')->nullable();
            $t->unsignedBigInteger('reserved_before')->nullable();
            $t->unsignedBigInteger('transaction_id')->nullable()->unique();
            $t->timestamp('expires_at');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_wallet_adjustments');
    }
};
