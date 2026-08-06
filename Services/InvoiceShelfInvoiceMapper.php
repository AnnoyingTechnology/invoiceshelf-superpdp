<?php

namespace Modules\SuperPdp\Services;

use App\Models\Address;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Tax;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Modules\SuperPdp\Exceptions\SuperPdpMappingException;

class InvoiceShelfInvoiceMapper
{
    private const MONEY_TOLERANCE_MINOR_UNITS = 1;

    public function mapToEn16931(Invoice $invoice, ?string $businessProcessType = null): array
    {
        $this->loadInvoiceGraph($invoice);

        $issues = $this->validateForEn16931($invoice, $businessProcessType);

        if ($issues !== []) {
            throw new SuperPdpMappingException($issues);
        }

        $currency = $invoice->currency;
        $currencyCode = $currency?->code ?? 'EUR';
        $businessProcessType = $this->businessProcessType($businessProcessType);

        return [
            'number' => $this->stringValue($invoice->invoice_number),
            'issue_date' => Carbon::parse($invoice->invoice_date)->toDateString(),
            'payment_due_date' => $invoice->due_date ? Carbon::parse($invoice->due_date)->toDateString() : null,
            'type_code' => 380,
            'currency_code' => $currencyCode,
            'process_control' => [
                'specification_identifier' => 'urn:cen.eu:en16931:2017',
                'business_process_type' => $businessProcessType,
            ],
            'notes' => $this->legalNotes(),
            'seller' => $this->seller($invoice),
            'buyer' => $this->buyer($invoice),
            'delivery_information' => [
                'delivery_date' => Carbon::parse($invoice->invoice_date)->toDateString(),
            ],
            'totals' => [
                'sum_invoice_lines_amount' => $this->money($this->sumLineNetAmount($invoice), $currency),
                'total_without_vat' => $this->money($invoice->sub_total, $currency),
                'total_vat_amount' => [
                    'value' => $this->money($invoice->tax, $currency),
                    'currency_code' => $currencyCode,
                ],
                'total_with_vat' => $this->money($invoice->total, $currency),
                'amount_due_for_payment' => $this->money($invoice->due_amount, $currency),
            ],
            'vat_break_down' => $this->vatBreakdown($invoice, $currency),
            'lines' => $invoice->items->values()->map(
                fn (InvoiceItem $item, int $index) => $this->line($invoice, $item, $index, $currency)
            )->all(),
        ];
    }

    public function validateForEn16931(Invoice $invoice, ?string $businessProcessType = null): array
    {
        $this->loadInvoiceGraph($invoice);

        $issues = [];
        $currency = $invoice->currency;
        $company = $invoice->company;
        $customer = $invoice->customer;
        $sellerAddress = $company?->address;
        $buyerAddress = $customer?->billingAddress ?: $customer?->shippingAddress;
        $businessProcessType = $this->businessProcessType($businessProcessType);

        $this->requireText(
            $issues,
            'process_control.business_process_type',
            $businessProcessType,
            'Choose the French billing framework: goods (B1), services (S1), or mixed (M1).',
        );

        if ($businessProcessType !== '' && ! in_array($businessProcessType, config('superpdp.business_process_types', []), true)) {
            $this->addIssue($issues, 'process_control.business_process_type', 'The French billing framework code is not supported.');
        }

        foreach ([
            'notes.PMT' => [config('superpdp.recovery_costs_note'), 'Configure the recovery-cost note required on French invoices.'],
            'notes.PMD' => [config('superpdp.late_payment_penalties_note'), 'Configure the late-payment penalties note required on French invoices.'],
            'notes.AAB' => [config('superpdp.early_payment_discount_note'), 'Configure the early-payment discount note, or state that no discount applies.'],
        ] as $path => [$value, $message]) {
            $this->requireText($issues, $path, $value, $message);
        }

        $this->requireText($issues, 'invoice.invoice_number', $invoice->invoice_number, 'Invoice number is required.');
        $this->requireText($issues, 'invoice.invoice_date', $invoice->invoice_date, 'Invoice issue date is required.');
        $this->requireText($issues, 'invoice.currency.code', $currency?->code, 'Invoice currency is required.');
        $this->requireText($issues, 'invoice.company.name', $company?->name, 'Seller company name is required.');
        $this->requireText($issues, 'invoice.customer.name', $customer?->company_name ?: $customer?->name, 'Buyer name is required.');

        $sellerRegistration = $this->sellerRegistrationValue($invoice);
        $sellerElectronicAddress = $this->sellerElectronicAddressValue();
        $this->requireText($issues, 'seller.legal_registration_identifier.value', $sellerRegistration, 'A valid seller SIREN or configured company number is required.');
        $this->requireText($issues, 'seller.electronic_address.value', $sellerElectronicAddress, 'Seller electronic address value is required.');

        if ($sellerElectronicAddress !== '' && ! preg_match('/^\d{9}(?:_.+)?$/', $sellerElectronicAddress)) {
            $this->addIssue($issues, 'seller.electronic_address.value', 'Seller electronic address must use SIREN or SIREN_suffix with scheme 0225.');
        }

        if ((int) $invoice->tax !== 0) {
            $this->requireText($issues, 'seller.vat_identifier', $company?->vat_id, 'Seller VAT identifier is required for VAT-bearing invoices.');
        }

        $buyerSiren = $this->sirenValue($customer?->tax_id);
        $this->requireText($issues, 'buyer.legal_registration_identifier.value', $buyerSiren, 'A valid buyer SIREN is required for B2B electronic invoicing.');
        $this->validateAddress($issues, 'seller.postal_address', $sellerAddress);
        $this->validateAddress($issues, 'buyer.postal_address', $buyerAddress);

        if (! $invoice->items instanceof Collection || $invoice->items->isEmpty()) {
            $this->addIssue($issues, 'invoice.lines', 'At least one invoice line is required.');
        }

        if ($this->usesInvoiceLevelVat($invoice) && $this->invoiceLevelVatRate($invoice) === null) {
            $this->addIssue(
                $issues,
                'invoice.vat_break_down',
                'Multiple invoice-level VAT rates cannot be assigned reliably to individual invoice lines.',
            );
        }

        foreach ($invoice->items->values() as $index => $item) {
            $prefix = 'invoice.lines.'.($index + 1);
            $this->requireText($issues, $prefix.'.item_information.name', $item->name, 'Line item name is required.');

            if ((float) $item->quantity == 0.0) {
                $this->addIssue($issues, $prefix.'.invoiced_quantity', 'Line quantity must not be zero.');
            }

            if ($item->taxes instanceof Collection && $item->taxes->count() > 1) {
                $this->addIssue($issues, $prefix.'.vat_information', 'Multiple taxes on a single line are not mapped yet.');
            }
        }

        $this->validateMoneyConsistency($issues, $invoice);
        $this->validateVatConsistency($issues, $invoice);

        return $issues;
    }

    private function businessProcessType(?string $value): string
    {
        return strtoupper(trim($value ?? (string) config('superpdp.business_process_type', '')));
    }

    private function legalNotes(): array
    {
        return [
            ['subject_code' => 'PMT', 'note' => trim((string) config('superpdp.recovery_costs_note'))],
            ['subject_code' => 'PMD', 'note' => trim((string) config('superpdp.late_payment_penalties_note'))],
            ['subject_code' => 'AAB', 'note' => trim((string) config('superpdp.early_payment_discount_note'))],
        ];
    }

    private function seller(Invoice $invoice): array
    {
        $company = $invoice->company;

        return array_filter([
            'name' => $this->stringValue($company->name),
            'electronic_address' => [
                'scheme' => config('superpdp.seller_electronic_address_scheme', '0225'),
                'value' => $this->sellerElectronicAddressValue(),
            ],
            'legal_registration_identifier' => [
                'scheme' => '0002',
                'value' => $this->sellerRegistrationValue($invoice),
            ],
            'vat_identifier' => $this->blankToNull($company->vat_id),
            'postal_address' => $this->postalAddress($company->address),
        ], fn ($value) => $value !== null);
    }

    private function buyer(Invoice $invoice): array
    {
        $customer = $invoice->customer;
        $address = $customer->billingAddress ?: $customer->shippingAddress;

        return array_filter([
            'name' => $this->stringValue($customer->company_name ?: $customer->name),
            'postal_address' => $this->postalAddress($address),
            'legal_registration_identifier' => [
                'scheme' => '0002',
                'value' => $this->sirenValue($customer->tax_id),
            ],
            'electronic_address' => [
                'scheme' => '0225',
                'value' => $this->sirenValue($customer->tax_id),
            ],
        ], fn ($value) => $value !== null);
    }

    private function line(Invoice $invoice, InvoiceItem $item, int $index, ?Currency $currency): array
    {
        $rate = $this->lineVatRate($item, $invoice);
        $vatCategory = $this->vatCategoryForRate($rate);

        return [
            'identifier' => (string) ($index + 1),
            'invoiced_quantity' => $this->decimal((float) $item->quantity),
            'invoiced_quantity_code' => 'C62',
            'net_amount' => $this->money($this->lineNetAmount($item), $currency),
            'price_details' => [
                'item_net_price' => $this->money($item->price, $currency),
                'item_price_base_quantity' => '1',
                'quantity_unit_code' => 'C62',
            ],
            'item_information' => array_filter([
                'name' => $this->stringValue($item->name),
                'description' => $this->blankToNull($item->description),
            ], fn ($value) => $value !== null),
            'vat_information' => array_filter([
                'invoiced_item_vat_category_code' => $vatCategory,
                'invoiced_item_vat_rate' => $this->decimal($rate),
                'exemption_reason' => $this->vatExemptionReason($vatCategory),
            ], fn ($value) => $value !== null),
        ];
    }

    private function postalAddress(?Address $address): array
    {
        return array_filter([
            'address_line1' => $this->blankToNull($address?->address_street_1),
            'address_line2' => $this->blankToNull($address?->address_street_2),
            'city' => $this->blankToNull($address?->city),
            'post_code' => $this->blankToNull($address?->zip),
            'country_subdivision' => $this->blankToNull($address?->state),
            'country_code' => 'FR',
        ], fn ($value) => $value !== null);
    }

    private function vatBreakdown(Invoice $invoice, ?Currency $currency): array
    {
        return $this->vatBreakdownMinorUnits($invoice)
            ->map(fn (array $breakdown) => array_filter([
                'vat_category_taxable_amount' => $this->money($breakdown['taxable_amount'], $currency),
                'vat_category_tax_amount' => $this->money($breakdown['tax_amount'], $currency),
                'vat_category_code' => $breakdown['category_code'],
                'vat_category_rate' => $this->decimal($breakdown['rate']),
                'vat_exemption_reason' => $this->vatExemptionReason($breakdown['category_code']),
            ], fn ($value) => $value !== null))
            ->values()
            ->all();
    }

    private function vatBreakdownMinorUnits(Invoice $invoice): Collection
    {
        if ((int) $invoice->tax === 0) {
            return collect([[
                'rate' => 0.0,
                'category_code' => config('superpdp.zero_vat_category', 'Z'),
                'taxable_amount' => (int) $invoice->sub_total,
                'tax_amount' => 0,
            ]]);
        }

        $invoiceLevelVatRate = $this->invoiceLevelVatRate($invoice);

        if ($this->usesInvoiceLevelVat($invoice) && $invoiceLevelVatRate !== null) {
            return collect([[
                'rate' => $invoiceLevelVatRate,
                'category_code' => $this->vatCategoryForRate($invoiceLevelVatRate),
                'taxable_amount' => (int) $invoice->sub_total,
                'tax_amount' => (int) $invoice->tax,
            ]]);
        }

        if ($invoice->taxes instanceof Collection && $invoice->taxes->isNotEmpty()) {
            return $invoice->taxes
                ->groupBy(fn ($tax) => $this->decimal((float) $tax->percent))
                ->map(function (Collection $taxes, string $rate) {
                    $taxAmount = (int) $taxes->sum('amount');
                    $rateFloat = (float) $rate;

                    return [
                        'rate' => $rateFloat,
                        'category_code' => $this->vatCategoryForRate($rateFloat),
                        'taxable_amount' => $this->taxableAmountFromTax($taxAmount, $rateFloat),
                        'tax_amount' => $taxAmount,
                    ];
                })
                ->values();
        }

        return $invoice->items
            ->groupBy(fn (InvoiceItem $item) => $this->decimal($this->lineVatRate($item)))
            ->map(function (Collection $items, string $rate) {
                $rateFloat = (float) $rate;

                return [
                    'rate' => $rateFloat,
                    'category_code' => $this->vatCategoryForRate($rateFloat),
                    'taxable_amount' => (int) $items->sum(fn (InvoiceItem $item) => $this->lineNetAmount($item)),
                    'tax_amount' => (int) $items->sum('tax'),
                ];
            })
            ->values();
    }

    private function validateAddress(array &$issues, string $path, ?Address $address): void
    {
        if (! $address) {
            $this->addIssue($issues, $path, 'Address is required.');

            return;
        }

        $this->requireText($issues, $path.'.address_line1', $address->address_street_1, 'Address line 1 is required.');
        $this->requireText($issues, $path.'.city', $address->city, 'City is required.');
        $this->requireText($issues, $path.'.post_code', $address->zip, 'Post code is required.');
    }

    private function validateMoneyConsistency(array &$issues, Invoice $invoice): void
    {
        $lineNetTotal = $this->sumLineNetAmount($invoice);

        if (! $this->sameMinorUnits($lineNetTotal, (int) $invoice->sub_total)) {
            $this->addIssue($issues, 'invoice.totals.sum_invoice_lines_amount', 'Line net amount sum does not match invoice subtotal.', [
                'line_net_sum' => $lineNetTotal,
                'invoice_sub_total' => (int) $invoice->sub_total,
            ]);
        }

        if (! $this->sameMinorUnits((int) $invoice->sub_total + (int) $invoice->tax, (int) $invoice->total)) {
            $this->addIssue($issues, 'invoice.totals.total_with_vat', 'Subtotal plus VAT does not match invoice total.', [
                'sub_total' => (int) $invoice->sub_total,
                'tax' => (int) $invoice->tax,
                'total' => (int) $invoice->total,
            ]);
        }
    }

    private function validateVatConsistency(array &$issues, Invoice $invoice): void
    {
        $invoiceLevelVatRate = $this->invoiceLevelVatRate($invoice);

        if ($this->usesInvoiceLevelVat($invoice) && $invoiceLevelVatRate !== null) {
            $expectedTax = (int) round((int) $invoice->sub_total * $invoiceLevelVatRate / 100);

            if (! $this->sameMinorUnits($expectedTax, (int) $invoice->tax)) {
                $this->addIssue($issues, 'invoice.vat_break_down', 'Invoice-level VAT amount does not match the invoice subtotal and VAT rate.', [
                    'expected_tax' => $expectedTax,
                    'invoice_tax' => (int) $invoice->tax,
                    'rate' => $invoiceLevelVatRate,
                ]);
            }
        } else {
            $lineTaxTotal = (int) $invoice->items->sum('tax');

            if (! $this->sameMinorUnits($lineTaxTotal, (int) $invoice->tax)) {
                $this->addIssue($issues, 'invoice.vat_break_down', 'Line VAT amount sum does not match invoice VAT total.', [
                    'line_tax_sum' => $lineTaxTotal,
                    'invoice_tax' => (int) $invoice->tax,
                ]);
            }
        }

        $breakdownTaxTotal = (int) $this->vatBreakdownMinorUnits($invoice)->sum('tax_amount');

        if (! $this->sameMinorUnits($breakdownTaxTotal, (int) $invoice->tax)) {
            $this->addIssue($issues, 'invoice.vat_break_down', 'VAT breakdown total does not match invoice VAT total.', [
                'breakdown_tax_sum' => $breakdownTaxTotal,
                'invoice_tax' => (int) $invoice->tax,
            ]);
        }
    }

    private function sumLineNetAmount(Invoice $invoice): int
    {
        return (int) $invoice->items->sum(fn (InvoiceItem $item) => $this->lineNetAmount($item));
    }

    private function lineNetAmount(InvoiceItem $item): int
    {
        return (int) $item->total - (int) $item->tax;
    }

    private function lineVatRate(InvoiceItem $item, ?Invoice $invoice = null): float
    {
        if ($item->taxes instanceof Collection && $item->taxes->isNotEmpty()) {
            return (float) $item->taxes->first()->percent;
        }

        if ((int) $item->tax !== 0) {
            return $this->percentFromAmounts($this->lineNetAmount($item), (int) $item->tax);
        }

        return $invoice ? (float) ($this->invoiceLevelVatRate($invoice) ?? 0) : 0;
    }

    private function usesInvoiceLevelVat(Invoice $invoice): bool
    {
        if (
            (int) $invoice->tax === 0
            || ! $invoice->taxes instanceof Collection
            || $invoice->taxes->isEmpty()
            || ! $invoice->items instanceof Collection
            || $invoice->items->isEmpty()
        ) {
            return false;
        }

        return $invoice->items->every(fn (InvoiceItem $item): bool => (int) $item->tax === 0
            && (! $item->taxes instanceof Collection || $item->taxes->isEmpty())
        );
    }

    private function invoiceLevelVatRate(Invoice $invoice): ?float
    {
        if (! $this->usesInvoiceLevelVat($invoice)) {
            return null;
        }

        $rates = $invoice->taxes
            ->map(fn (Tax $tax): string => $this->decimal((float) $tax->percent))
            ->unique()
            ->values();

        return $rates->count() === 1 ? (float) $rates->first() : null;
    }

    private function taxableAmountFromTax(int $taxAmount, float $rate): int
    {
        if ($rate <= 0.0) {
            return 0;
        }

        return (int) round($taxAmount / $rate * 100);
    }

    private function percentFromAmounts(int $netAmount, int $taxAmount): float
    {
        if ($netAmount === 0) {
            return 0.0;
        }

        return round($taxAmount / abs($netAmount) * 100, 4);
    }

    private function vatCategoryForRate(float $rate): string
    {
        return $rate > 0.0 ? 'S' : config('superpdp.zero_vat_category', 'Z');
    }

    private function sellerRegistrationValue(Invoice $invoice): string
    {
        return $this->sirenValue($invoice->company?->tax_id ?: config('superpdp.company_number'));
    }

    private function sellerElectronicAddressValue(): string
    {
        $value = $this->stringValue(config('superpdp.seller_electronic_address_value') ?: config('superpdp.company_number'));

        if (preg_match('/^\d{9}(?:_.+)?$/', $value)) {
            return $value;
        }

        return $this->sirenValue($value);
    }

    private function sirenValue(mixed $value): string
    {
        $digits = preg_replace('/\D+/', '', $this->stringValue($value));

        if (strlen($digits) === 14) {
            return substr($digits, 0, 9);
        }

        return strlen($digits) === 9 ? $digits : '';
    }

    private function money(int|float|null $minorUnits, ?Currency $currency): string
    {
        $precision = (int) ($currency?->precision ?? 2);
        $divisor = 10 ** $precision;

        return number_format(((float) $minorUnits) / $divisor, $precision, '.', '');
    }

    private function decimal(int|float|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        $formatted = rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.');

        return $formatted === '' || $formatted === '-0' ? '0' : $formatted;
    }

    private function vatExemptionReason(string $vatCategory): ?string
    {
        if ($vatCategory !== 'E') {
            return null;
        }

        return $this->blankToNull(config('superpdp.vat_exemption_reason'));
    }

    private function sameMinorUnits(int $left, int $right): bool
    {
        return abs($left - $right) <= self::MONEY_TOLERANCE_MINOR_UNITS;
    }

    private function requireText(array &$issues, string $path, mixed $value, string $message): void
    {
        if ($this->blankToNull($value) === null) {
            $this->addIssue($issues, $path, $message);
        }
    }

    private function addIssue(array &$issues, string $path, string $message, array $context = []): void
    {
        $issue = [
            'path' => $path,
            'message' => $message,
        ];

        if ($context !== []) {
            $issue['context'] = $context;
        }

        $issues[] = $issue;
    }

    private function blankToNull(mixed $value): ?string
    {
        $value = $this->stringValue($value);

        return $value === '' ? null : $value;
    }

    private function stringValue(mixed $value): string
    {
        return trim((string) ($value ?? ''));
    }

    private function loadInvoiceGraph(Invoice $invoice): void
    {
        $invoice->loadMissing([
            'company.address',
            'currency',
            'customer.billingAddress',
            'customer.shippingAddress',
            'items.taxes',
            'taxes',
        ]);
    }
}
