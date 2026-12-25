<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One proposal for each business, so the client keeps the same private link.
        Schema::create('proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->unique()->constrained()->restrictOnDelete();
            $table->timestamps();
        });

        // Every change is a new row. What a version was made from and what it says never change.
        Schema::create('proposal_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('status', 20)->index();
            $table->string('failure_reason', 500)->nullable();
            $table->foreignId('solution_id')->constrained()->restrictOnDelete();
            $table->foreignId('demo_version_id')->constrained()->restrictOnDelete();
            $table->json('offer');
            $table->json('details');
            $table->unsignedBigInteger('essentials_price_paise');
            $table->unsignedBigInteger('plus_price_paise');
            // The texts with their evidence, and the same texts as the portal gets them. Empty until written.
            $table->json('content')->nullable();
            $table->json('fields')->nullable();
            // Who approved it or sent it back. No foreign key, as in the audit log.
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->string('sent_back_reason', 500)->nullable();
            $table->timestamps();
            $table->unique(['proposal_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposal_versions');
        Schema::dropIfExists('proposals');
    }
};
