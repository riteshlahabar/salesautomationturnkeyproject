<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('research_dossiers', function (Blueprint $table) {
            // The main colours of the business's own website, most used first; empty for older dossiers.
            $table->json('website_colours')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('research_dossiers', function (Blueprint $table) {
            $table->dropColumn('website_colours');
        });
    }
};
