<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('force_join_channels', function (Blueprint $table) {
            $table->id();

            $table->bigInteger('channel_id')->unique();

            $table->string('title');

            $table->string('username')->nullable();

            $table->text('invite_link');

            $table->string('button_text')->nullable();

            $table->boolean('is_active')->default(true);

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('force_join_channels');
    }
};
