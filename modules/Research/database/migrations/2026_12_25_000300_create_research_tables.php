<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_dossiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('status', 20)->index();
            $table->json('limitations');
            $table->string('failure_reason')->nullable();
            // A filled time means the step is finished and is never paid for again.
            $table->timestamp('website_read_at')->nullable();
            $table->timestamp('facts_extracted_at')->nullable();
            $table->timestamp('analysed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'version']);
        });

        Schema::create('research_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dossier_id')->constrained('research_dossiers')->cascadeOnDelete();
            $table->text('url');
            $table->text('title')->nullable();
            $table->text('content');
            $table->timestamp('fetched_at');
            $table->timestamps();
        });

        Schema::create('research_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dossier_id')->constrained('research_dossiers')->cascadeOnDelete();
            $table->foreignId('source_id')->nullable()->constrained('research_sources')->cascadeOnDelete();
            $table->string('section', 30);
            $table->string('topic', 40);
            $table->text('statement');
            $table->string('kind', 20)->index();
            $table->string('confidence', 10);
            $table->text('quote')->nullable();
            $table->json('evidence_claim_ids');
            $table->boolean('is_based_on_upload')->default(false);
            $table->boolean('is_conflicting')->default(false);
            $table->string('downgrade_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('technology_opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dossier_id')->constrained('research_dossiers')->cascadeOnDelete();
            $table->string('category', 40);
            $table->string('title');
            $table->text('description');
            $table->text('rationale');
            $table->text('impact');
            $table->string('kind', 20);
            $table->string('confidence', 10);
            $table->json('evidence_claim_ids');
            $table->boolean('is_based_on_upload')->default(false);
            $table->timestamps();
        });

        Schema::create('opportunity_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dossier_id')->unique()->constrained('research_dossiers')->cascadeOnDelete();
            $table->unsignedSmallInteger('total')->index();
            $table->string('category', 30)->index();
            $table->string('confidence', 10);
            $table->text('explanation');
            $table->string('next_action');
            $table->boolean('is_qualified');
            $table->json('dimensions');
            $table->timestamp('announced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opportunity_scores');
        Schema::dropIfExists('technology_opportunities');
        Schema::dropIfExists('research_claims');
        Schema::dropIfExists('research_sources');
        Schema::dropIfExists('research_dossiers');
    }
};
