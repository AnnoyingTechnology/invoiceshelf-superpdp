<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('super_pdp_invoice_syncs', 'company_id')) {
            Schema::table('super_pdp_invoice_syncs', function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable()->after('id')->index();
            });
        }

        $configuredCompanyId = (int) (config('superpdp.invoiceshelf_company_id') ?: config('superpdp.incoming_company_id'));

        if ($configuredCompanyId <= 0 && Schema::hasTable('companies') && DB::table('companies')->count() === 1) {
            $configuredCompanyId = (int) DB::table('companies')->value('id');
        }

        DB::table('super_pdp_invoice_syncs')
            ->whereNull('company_id')
            ->orderBy('id')
            ->each(function (object $sync) use ($configuredCompanyId): void {
                $companyId = null;

                if ($sync->invoice_id && Schema::hasTable('invoices')) {
                    $companyId = DB::table('invoices')->where('id', $sync->invoice_id)->value('company_id');
                }

                if (! $companyId && $sync->expense_id && Schema::hasTable('expenses')) {
                    $companyId = DB::table('expenses')->where('id', $sync->expense_id)->value('company_id');
                }

                $companyId = (int) ($companyId ?: $configuredCompanyId);

                if ($companyId > 0) {
                    DB::table('super_pdp_invoice_syncs')->where('id', $sync->id)->update(['company_id' => $companyId]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('super_pdp_invoice_syncs', 'company_id')) {
            Schema::table('super_pdp_invoice_syncs', function (Blueprint $table) {
                $table->dropIndex(['company_id']);
                $table->dropColumn('company_id');
            });
        }
    }
};
