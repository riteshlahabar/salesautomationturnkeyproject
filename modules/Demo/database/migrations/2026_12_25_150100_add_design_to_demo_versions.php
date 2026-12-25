<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_versions', function (Blueprint $table) {
            // The look and where it came from. Versions made before this have none; their file stays as it is.
            $table->json('design')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('demo_versions', function (Blueprint $table) {
            $table->dropColumn('design');
        });
    }
};
