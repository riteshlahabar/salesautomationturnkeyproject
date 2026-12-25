<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row a month. Its amount includes money set aside for calls that are still running.
        Schema::create('ai_monthly_spends', function (Blueprint $table) {
            $table->id();
            $table->string('month', 7)->unique();
            $table->bigInteger('spent_nano_usd')->default(0);
            $table->timestamps();
        });

        Schema::create('ai_usages', function (Blueprint $table) {
            $table->id();
            $table->string('month', 7)->index();
            $table->string('task', 50);
            $table->string('provider', 30);
            $table->string('model', 100);
            $table->string('prompt_version', 50);
            $table->string('status', 20)->index();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->bigInteger('cost_nano_usd');
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedSmallInteger('retries')->default(0);
            $table->string('error')->nullable();
            $table->unsignedBigInteger('business_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usages');
        Schema::dropIfExists('ai_monthly_spends');
    }
};
