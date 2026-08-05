<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('super_pdp_invoice_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('super_pdp_invoice_sync_id')->index();
            $table->unsignedBigInteger('superpdp_event_id')->nullable()->unique();
            $table->string('status_code', 64)->nullable()->index();
            $table->json('payload')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('super_pdp_invoice_events');
    }
};
