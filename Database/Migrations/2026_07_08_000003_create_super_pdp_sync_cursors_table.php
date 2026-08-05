<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('super_pdp_sync_cursors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64)->unique();
            $table->unsignedBigInteger('last_seen_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('super_pdp_sync_cursors');
    }
};
