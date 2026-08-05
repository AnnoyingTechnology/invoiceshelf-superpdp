<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('super_pdp_invoice_syncs', function (Blueprint $table) {
            $table->unsignedBigInteger('expense_id')->nullable()->unique();
            $table->unsignedInteger('processing_attempts')->default(0);
            $table->timestamp('processing_started_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('next_retry_at')->nullable()->index();
            $table->index(['direction', 'invoice_id']);
        });
    }

    public function down(): void
    {
        Schema::table('super_pdp_invoice_syncs', function (Blueprint $table) {
            $table->dropIndex(['direction', 'invoice_id']);
            $table->dropIndex(['next_retry_at']);
            $table->dropUnique(['expense_id']);
            $table->dropColumn([
                'expense_id',
                'processing_attempts',
                'processing_started_at',
                'processed_at',
                'next_retry_at',
            ]);
        });
    }
};
