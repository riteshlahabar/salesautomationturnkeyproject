<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demos', function (Blueprint $table) {
            $table->id();
            // No foreign key: the Solution module makes its table on its own.
            $table->unsignedBigInteger('solution_id')->unique();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->index();
            // Goes up only when a person asks for a new demo.
            $table->unsignedSmallInteger('round')->default(1);
            // What this round is made from, so a later change of the solution cannot mix two designs.
            $table->json('spec')->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('demo_versions', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('demo_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->unsignedSmallInteger('round');
            // 0 is the first answer of the AI, 1 its first repair.
            $table->unsignedSmallInteger('repair_attempt');
            // Saved as soon as it is paid for; the file can always be made from it again.
            $table->json('content');
            $table->string('file_path')->nullable();
            $table->string('file_hash', 64)->nullable();
            // Empty until it is tested.
            $table->boolean('is_publishable')->nullable();
            $table->timestamps();
            $table->unique(['demo_id', 'version']);
        });

        Schema::create('demo_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demo_version_id')->constrained()->cascadeOnDelete();
            $table->string('checker_version', 20);
            $table->unsignedSmallInteger('critical_count');
            $table->unsignedSmallInteger('warning_count');
            $table->json('findings');
            $table->boolean('is_publishable');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_tests');
        Schema::dropIfExists('demo_versions');
        Schema::dropIfExists('demos');
    }
};
