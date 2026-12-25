<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);
            // The same news can be told twice; this keeps it one alert.
            $table->string('unique_key', 60)->unique();
            $table->unsignedBigInteger('proposal_id')->index();
            $table->foreign('proposal_id')->references('proposal_id')->on('intentscore_proposals')->cascadeOnDelete();
            $table->foreignId('engagement_event_id')->nullable()->index()->constrained('intentscore_events')->cascadeOnDelete();
            $table->timestamps();
        });

        // Each user reads for themselves, so one user cannot hide an alert from another.
        Schema::create('dashboard_alert_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_id')->constrained('dashboard_alerts')->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->unique(['alert_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_alert_reads');
        Schema::dropIfExists('dashboard_alerts');
    }
};
