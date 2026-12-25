<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A business keeps the upload and row it was first added from. A row that is the same as an
 * earlier row still in review keeps that row number, so it gets its business when that row is decided.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->foreignId('source_upload_id')->nullable()->constrained('lead_import_batches')->nullOnDelete();
            $table->unsignedInteger('source_row_number')->nullable();
        });

        Schema::table('lead_import_rows', function (Blueprint $table) {
            $table->unsignedInteger('matched_row_number')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lead_import_rows', function (Blueprint $table) {
            $table->dropColumn('matched_row_number');
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_upload_id');
            $table->dropColumn('source_row_number');
        });
    }
};
