<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per proposal of the Proposal module, with its place in the portal and the newest numbers.
        Schema::create('intentscore_proposals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('proposal_id')->unique();
            $table->string('external_id', 100)->unique();
            $table->unsignedBigInteger('portal_id')->nullable();
            $table->string('reference', 50)->nullable();
            $table->text('url')->nullable();
            $table->string('failure_reason', 500)->nullable();

            $table->unsignedInteger('intent_score')->default(0);
            $table->string('intent_level', 20)->nullable()->index();
            $table->unsignedInteger('visits')->default(0);
            $table->unsignedInteger('repeat_visits')->default(0);
            $table->unsignedInteger('active_seconds')->default(0);
            $table->json('section_seconds')->nullable();
            $table->unsignedInteger('cta_clicks')->default(0);
            $table->unsignedInteger('bookings')->default(0);
            $table->timestamp('last_activity_at')->nullable();

            // The numbers are old while the newest event is newer than the event they were read for.
            $table->unsignedBigInteger('newest_event_id')->default(0);
            $table->unsignedBigInteger('refreshed_event_id')->default(0);
            $table->timestamp('high_interest_announced_at')->nullable();
            $table->timestamps();
        });

        // The portal keeps only the newest version, so the times tell which version a visitor saw.
        Schema::create('intentscore_sent_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sent_proposal_id')->constrained('intentscore_proposals')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->timestamp('sent_at');
            $table->unique(['sent_proposal_id', 'version']);
        });

        Schema::create('intentscore_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sent_proposal_id')->constrained('intentscore_proposals')->cascadeOnDelete();
            $table->unsignedInteger('version')->nullable();
            $table->string('portal_event_id', 40)->unique();
            $table->string('type', 60);
            $table->string('section', 60)->nullable();
            $table->string('label', 200)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('booking_name', 120)->nullable();
            $table->string('booking_whatsapp', 20)->nullable();
            $table->timestamp('booking_starts_at')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamp('announced_at')->nullable();
            $table->timestamps();
            $table->index(['sent_proposal_id', 'occurred_at']);
            $table->index(['type', 'announced_at']);
        });

        // One row: how far the events of the portal are read.
        Schema::create('intentscore_feeds', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->string('cursor', 40)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intentscore_feeds');
        Schema::dropIfExists('intentscore_events');
        Schema::dropIfExists('intentscore_sent_versions');
        Schema::dropIfExists('intentscore_proposals');
    }
};
