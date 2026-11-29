<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('minimum_amount')
                ->default(500000)
                ->change();
        });

        DB::table('payment_settings')
            ->where('minimum_amount', 50000)
            ->update(['minimum_amount' => 500000]);
    }

    public function down(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('minimum_amount')
                ->default(50000)
                ->change();
        });

        DB::table('payment_settings')
            ->where('minimum_amount', 500000)
            ->update(['minimum_amount' => 50000]);
    }
};

