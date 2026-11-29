<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('wallet_id')
                ->constrained('wallets')
                ->cascadeOnDelete();

            $table->foreignId('telegram_user_id')
                ->constrained('telegram_users')
                ->cascadeOnDelete();

            $table->foreignId('deposit_request_id')
                ->nullable()
                ->unique()
                ->constrained('deposit_requests')
                ->nullOnDelete();

            $table->string('type', 30);

            $table->unsignedBigInteger('amount');

            $table->unsignedBigInteger('balance_before');

            $table->unsignedBigInteger('balance_after');

            $table->string('description')->nullable();

            $table->timestamps();

            $table->index(['wallet_id', 'created_at']);
            $table->index(['telegram_user_id', 'created_at']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};

