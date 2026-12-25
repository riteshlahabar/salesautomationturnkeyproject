<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // How a sent proposal ended. One row for each proposal; older values are in the audit log.
        Schema::create('proposal_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->unique()->constrained()->restrictOnDelete();
            $table->string('outcome', 10);
            // Only when won.
            $table->unsignedBigInteger('deal_value_paise')->nullable();
            $table->unsignedBigInteger('advance_paise')->nullable();
            // Only when lost.
            $table->string('lost_reason', 30)->nullable();
            $table->string('note', 500)->nullable();
            // When it became won or lost. Correcting an amount or a reason does not move it.
            $table->timestamp('decided_at');
            // Who saved it last. No foreign key, as in the audit log.
            $table->unsignedBigInteger('recorded_by');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposal_results');
    }
};
