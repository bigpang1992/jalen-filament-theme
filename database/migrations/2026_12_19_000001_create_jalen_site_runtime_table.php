<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jalen_site_runtime', function (Blueprint $table): void {
            $table->id();
            $table->string('site_kind', 32)->nullable();
            $table->string('front_skin', 64)->nullable();
            $table->unsignedBigInteger('landing_home_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jalen_site_runtime');
    }
};
