<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Paise, percent: the unit belongs to the key. See the PricingKey enum.
        Schema::create('pricing_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->bigInteger('value');
            $table->timestamps();
        });

        Schema::create('solutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            // One solution for each research version, however often the event is repeated.
            $table->foreignId('dossier_id')->unique()->constrained('research_dossiers')->restrictOnDelete();
            $table->unsignedSmallInteger('version');
            $table->string('status', 20)->index();
            $table->text('status_reason')->nullable();
            $table->string('title')->nullable();
            $table->text('summary')->nullable();
            $table->string('complexity', 20)->nullable();
            $table->text('complexity_reason')->nullable();
            $table->json('needs');
            $table->json('impacts');
            $table->json('risks');
            $table->json('assumptions');
            $table->json('flags');
            $table->json('demo')->nullable();
            $table->json('minimum_price_ids');
            $table->foreignId('chosen_minimum_price_id')->nullable()->constrained('minimum_prices')->restrictOnDelete();
            // A filled time means the AI has answered and is never paid for this solution again.
            $table->timestamp('designed_at')->nullable();
            $table->timestamp('announced_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'version']);
        });

        Schema::create('solution_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solution_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_optional')->default(false);
            $table->string('name');
            $table->text('description');
            $table->json('need_keys');
            $table->string('fit', 20);
            $table->text('fit_note')->nullable();
            $table->foreignId('service_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('component_id')->nullable()->constrained()->restrictOnDelete();
            $table->json('integrations');
            $table->json('hours');
            $table->json('minimum_price_ids');
            $table->timestamps();
        });

        // History: rows are only added. user_id has no foreign key, as in the audit log.
        Schema::create('price_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solution_id')->constrained()->restrictOnDelete();
            $table->string('kind', 20);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('old_price_paise')->nullable();
            $table->unsignedBigInteger('price_paise');
            $table->unsignedBigInteger('target_close_paise');
            $table->unsignedBigInteger('negotiation_low_paise');
            $table->foreignId('minimum_price_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('minimum_price_paise');
            $table->unsignedBigInteger('cost_paise');
            $table->bigInteger('gross_margin_paise');
            $table->integer('gross_margin_basis_points');
            $table->json('cost_parts');
            $table->json('milestones');
            $table->json('optional_modules');
            $table->json('assumptions');
            $table->json('settings');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_calculations');
        Schema::dropIfExists('solution_modules');
        Schema::dropIfExists('solutions');
        Schema::dropIfExists('pricing_settings');
    }
};
