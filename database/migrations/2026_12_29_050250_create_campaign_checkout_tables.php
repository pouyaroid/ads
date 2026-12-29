<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('budget_plans')) {
            Schema::create('budget_plans', function (Blueprint $t) {
                $t->id();
                $t->string('name', 40);
                $t->unsignedBigInteger('amount');
                $t->boolean('enabled')->default(true);
                $t->unsignedInteger('revision')->default(1);
                $t->timestamps();
            });
        }
        if (! DB::table('budget_plans')->exists()) {
            DB::transaction(function () {
                foreach (['آزمایشی' => 500000, 'شروع' => 1000000, 'رشد' => 2000000, 'یک شروع جدی' => 4000000] as $name => $amount) {
                    DB::table('budget_plans')->insert(['name' => $name, 'amount' => $amount, 'created_at' => now(), 'updated_at' => now()]);
                }
            });
        }
        if (! Schema::hasTable('campaign_payments')) {
            Schema::create('campaign_payments', function (Blueprint $t) {
                $t->foreignId('deposit_id')->primary()->constrained('deposit_requests');
                $t->foreignId('campaign_id')->constrained('ad_campaigns');
                $t->unsignedBigInteger('budget');
                $t->unsignedBigInteger('tariff');
                $t->unsignedBigInteger('initial_balance');
                $t->string('card_number', 32);
                $t->string('card_holder');
                $t->string('receipt')->nullable();
                $t->char('receipt_hash', 64)->nullable()->unique();
                $t->string('decision', 24)->nullable();
                $t->unsignedBigInteger('reviewer')->nullable();
                $t->unsignedBigInteger('final_balance')->nullable();
                $t->string('outcome', 32)->nullable();
                $t->timestamp('notify_at')->nullable()->index();
                $t->timestamp('admin_sent')->nullable();
                $t->timestamp('user_sent')->nullable();
                $t->timestamps();
                $t->index(['campaign_id', 'deposit_id']);
            });
        }
    }

    public function down(): void
    {
        if (DB::table('campaign_payments')->exists()) {
            throw new RuntimeException('Payment history exists. Keep the additive tables.');
        }
        Schema::dropIfExists('campaign_payments');
        Schema::dropIfExists('budget_plans');
    }
};
