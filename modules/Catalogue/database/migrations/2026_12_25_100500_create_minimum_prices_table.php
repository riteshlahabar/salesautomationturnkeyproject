<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('minimum_prices', function (Blueprint $table) {
            $table->id();
            $table->string('solution', 150)->unique();
            $table->unsignedBigInteger('minimum_price_paise');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minimum_prices');
    }
};
