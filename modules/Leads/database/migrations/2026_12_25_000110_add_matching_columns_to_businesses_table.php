<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The unique indexes are the last guard against duplicates when two uploads run together.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('website_domain')->nullable()->unique();
            $table->string('name_key')->nullable();
            $table->string('name_block', 3)->nullable();
            $table->string('city_key')->nullable();

            $table->index(['city_key', 'name_block']);
            $table->dropIndex(['mobile']);
            $table->dropIndex(['email']);
            $table->unique('mobile');
            $table->unique('email');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropUnique(['mobile']);
            $table->dropUnique(['email']);
            $table->index('mobile');
            $table->index('email');
            $table->dropIndex(['city_key', 'name_block']);
            $table->dropUnique(['website_domain']);
            $table->dropColumn(['website_domain', 'name_key', 'name_block', 'city_key']);
        });
    }
};
