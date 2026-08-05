<?php

namespace Modules\SuperPdp\Services;

use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Currency;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Exceptions\SuperPdpImportBlockedException;

class SuperPdpIncomingExpenseImporter
{
    public function __construct(private readonly SuperPdpSyncRepository $syncRepository) {}

    public function import(
        SuperPdpInvoiceSync $sync,
        ?int $companyId = null,
        ?int $categoryId = null,
        ?int $creatorId = null,
    ): SuperPdpInvoiceSync {
        return DB::transaction(function () use ($sync, $companyId, $categoryId, $creatorId): SuperPdpInvoiceSync {
            $sync = SuperPdpInvoiceSync::query()->lockForUpdate()->findOrFail($sync->id);

            if ($sync->expense_id) {
                if (! Expense::query()->whereKey($sync->expense_id)->exists()) {
                    throw new SuperPdpImportBlockedException('Incoming sync references a missing InvoiceShelf expense.');
                }

                return $sync;
            }

            if ($sync->status !== 'incoming_staged') {
                throw new SuperPdpImportBlockedException('Incoming invoice must be staged before it can be imported.');
            }

            [$company, $category, $creator] = $this->importOwners($companyId, $categoryId, $creatorId);

            if ($sync->company_id && (int) $sync->company_id !== (int) $company->id) {
                throw new SuperPdpImportBlockedException('Incoming invoice does not belong to the selected InvoiceShelf company.');
            }
            $summary = $sync->metadata['incoming']['summary'] ?? [];
            $currency = Currency::query()->where('code', $summary['currency_code'] ?? '')->first();

            if (! $currency) {
                throw new SuperPdpImportBlockedException('Incoming invoice currency is not configured in InvoiceShelf.');
            }

            $companyCurrencyId = (int) CompanySetting::getSetting('currency', $company->id);

            if ($companyCurrencyId <= 0 || $companyCurrencyId !== (int) $currency->id) {
                throw new SuperPdpImportBlockedException('Automatic import requires the incoming currency to match the company currency.');
            }

            if ((int) ($summary['type_code'] ?? 0) !== 380) {
                throw new SuperPdpImportBlockedException('Automatic import currently supports invoice type 380 only.');
            }

            $amount = $this->minorUnits($summary['total_with_vat'] ?? null, (int) $currency->precision);
            $pdfPath = $sync->metadata['incoming']['artifacts']['factur_x']['path'] ?? null;

            if (! $pdfPath || ! is_readable($pdfPath)) {
                throw new SuperPdpImportBlockedException('Staged Factur-X document is not readable.');
            }

            $expense = Expense::query()->create([
                'expense_date' => $summary['issue_date'],
                'amount' => $amount,
                'base_amount' => $amount,
                'exchange_rate' => 1,
                'currency_id' => $currency->id,
                'expense_category_id' => $category->id,
                'company_id' => $company->id,
                'creator_id' => $creator->id,
                'customer_id' => null,
                'payment_method_id' => null,
                'notes' => sprintf(
                    'SUPER PDP incoming invoice %s from %s (remote id %d).',
                    $summary['number'],
                    $summary['seller_name'],
                    $sync->superpdp_invoice_id,
                ),
            ]);

            $expense->addMedia($pdfPath)
                ->preservingOriginal()
                ->usingFileName(basename($pdfPath))
                ->toMediaCollection('receipts');

            return $this->syncRepository->recordIncomingImport($sync, $expense);
        }, 3);
    }

    private function importOwners(?int $companyId, ?int $categoryId, ?int $creatorId): array
    {
        $companyId = (int) ($companyId ?: config('superpdp.incoming_company_id'));
        $categoryId = (int) ($categoryId ?: config('superpdp.incoming_expense_category_id'));
        $creatorId = (int) ($creatorId ?: config('superpdp.incoming_creator_id'));

        if ($companyId <= 0 || $categoryId <= 0 || $creatorId <= 0) {
            throw new SuperPdpImportBlockedException('Automatic import requires company, expense category, and creator ids.');
        }

        $company = Company::query()->find($companyId);
        $category = ExpenseCategory::query()->whereKey($categoryId)->where('company_id', $companyId)->first();
        $creator = User::query()
            ->whereKey($creatorId)
            ->whereHas('companies', fn ($query) => $query->where('companies.id', $companyId))
            ->first();

        if (! $company || ! $category || ! $creator) {
            throw new SuperPdpImportBlockedException('Configured incoming import ownership is invalid or inconsistent.');
        }

        return [$company, $category, $creator];
    }

    private function minorUnits(mixed $amount, int $precision): int
    {
        if (! is_numeric($amount)) {
            throw new SuperPdpImportBlockedException('Incoming invoice total is not numeric.');
        }

        $minorUnits = (int) round((float) $amount * (10 ** $precision));

        if ($minorUnits <= 0) {
            throw new SuperPdpImportBlockedException('Incoming invoice total must be positive for Expense import.');
        }

        return $minorUnits;
    }
}
