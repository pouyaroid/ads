<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_sales_reports', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('admin_id')->index();
            $t->string('name', 100);
            $t->longText('snapshot');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_sales_reports');
    }
};
