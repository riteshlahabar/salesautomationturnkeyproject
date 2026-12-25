<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Only rows that were not added straight away are kept here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_import_batch_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('status', 20)->index();
            $table->jsonb('data');
            $table->jsonb('reasons');
            $table->foreignId('matched_business_id')->nullable()->index()->constrained('businesses')->nullOnDelete();
            $table->timestamps();

            $table->unique(['lead_import_batch_id', 'row_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_import_rows');
    }
};
