<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('super_pdp_invoice_syncs', function (Blueprint $table) {
            $table->string('remote_status', 64)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('super_pdp_invoice_syncs', function (Blueprint $table) {
            $table->dropIndex(['remote_status']);
            $table->dropColumn('remote_status');
        });
    }
};
