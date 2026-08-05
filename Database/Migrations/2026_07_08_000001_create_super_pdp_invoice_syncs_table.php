<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('super_pdp_invoice_syncs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->nullable()->index();
            $table->string('direction', 8)->default('out');
            $table->string('external_id', 36)->nullable()->unique();
            $table->string('processing_rule', 32)->nullable();
            $table->unsignedBigInteger('superpdp_invoice_id')->nullable()->unique();
            $table->string('payload_hash', 64)->nullable();
            $table->string('status', 64)->default('pending')->index();
            $table->json('status_codes')->nullable();
            $table->unsignedBigInteger('last_event_id')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('super_pdp_invoice_syncs');
    }
};
