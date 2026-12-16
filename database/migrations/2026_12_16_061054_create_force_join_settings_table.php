<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('force_join_settings', function (Blueprint $table) {
            $table->id();

            $table->boolean('is_enabled')->default(false);

            $table->boolean('check_existing_users')->default(false);

            $table->text('message')->nullable();

            $table->string('check_button_text')
                ->default('✅ عضو شدم | بررسی عضویت');

            $table->string('not_joined_message')
                ->default('❌ هنوز در تمام کانال‌ها عضو نشده‌اید.');

            $table->timestamps();
        });

        DB::table('force_join_settings')->insert([
            'id' => 1,
            'is_enabled' => false,
            'check_existing_users' => false,
            'message' => "👋 به سامانه تبلیغات خوش آمدید.\n\n"
                . "برای استفاده از امکانات سامانه، ابتدا در کانال‌های زیر عضو شوید.\n\n"
                . "سپس روی دکمه بررسی عضویت بزنید.",
            'check_button_text' => '✅ عضو شدم | بررسی عضویت',
            'not_joined_message' => '❌ هنوز در تمام کانال‌ها عضو نشده‌اید.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('force_join_settings');
    }
};
