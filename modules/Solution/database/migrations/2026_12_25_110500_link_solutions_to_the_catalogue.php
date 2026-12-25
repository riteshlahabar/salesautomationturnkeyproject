<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Runs after the catalogue tables are made. A catalogue record that a solution uses cannot be deleted. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solutions', function (Blueprint $table) {
            $table->foreign('chosen_minimum_price_id')->references('id')->on('minimum_prices')->restrictOnDelete();
        });

        Schema::table('solution_modules', function (Blueprint $table) {
            $table->foreign('service_id')->references('id')->on('services')->restrictOnDelete();
            $table->foreign('component_id')->references('id')->on('components')->restrictOnDelete();
        });

        Schema::table('price_calculations', function (Blueprint $table) {
            $table->foreign('minimum_price_id')->references('id')->on('minimum_prices')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('price_calculations', fn (Blueprint $table) => $table->dropForeign(['minimum_price_id']));
        Schema::table('solution_modules', function (Blueprint $table) {
            $table->dropForeign(['service_id']);
            $table->dropForeign(['component_id']);
        });
        Schema::table('solutions', fn (Blueprint $table) => $table->dropForeign(['chosen_minimum_price_id']));
    }
};
