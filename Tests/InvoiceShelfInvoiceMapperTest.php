<?php

use App\Models\Address;
use App\Models\Company;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Tax;
use Illuminate\Support\Collection;
use Modules\SuperPdp\Exceptions\SuperPdpMappingException;
use Modules\SuperPdp\Services\InvoiceShelfInvoiceMapper;

function mapperFixture(array $overrides = []): Invoice
{
    config([
        'superpdp.company_number' => '123456789',
        'superpdp.seller_electronic_address_value' => '123456789',
        'superpdp.seller_electronic_address_scheme' => '0225',
        'superpdp.business_process_type' => 'S1',
        'superpdp.recovery_costs_note' => 'Recovery costs are EUR 40.',
        'superpdp.late_payment_penalties_note' => 'Late-payment penalties apply.',
        'superpdp.early_payment_discount_note' => 'No discount for early payment.',
        'superpdp.zero_vat_category' => 'Z',
        'superpdp.vat_exemption_reason' => null,
    ]);

    $currency = (new Currency)->forceFill([
        'code' => fixtureValue($overrides, 'currency_code', 'EUR'),
        'precision' => fixtureValue($overrides, 'currency_precision', 2),
    ]);

    $sellerAddress = (new Address)->forceFill(fixtureValue($overrides, 'seller_address', [
        'address_street_1' => '1 rue de la Paix',
        'address_street_2' => null,
        'city' => 'Paris',
        'state' => 'Ile-de-France',
        'zip' => '75002',
    ]));

    $company = (new Company)->forceFill([
        'name' => fixtureValue($overrides, 'company_name', 'Julien Arnaud'),
        'tax_id' => fixtureValue($overrides, 'company_tax_id', '123456789'),
        'vat_id' => fixtureValue($overrides, 'company_vat_id', 'FR00123456789'),
    ]);
    $company->setRelation('address', $sellerAddress);

    $buyerAddress = (new Address)->forceFill(fixtureValue($overrides, 'buyer_address', [
        'address_street_1' => '10 avenue des Clients',
        'address_street_2' => null,
        'city' => 'Lyon',
        'state' => 'Rhone',
        'zip' => '69002',
    ]));

    $customer = (new Customer)->forceFill([
        'name' => fixtureValue($overrides, 'customer_name', 'Client Contact'),
        'company_name' => fixtureValue($overrides, 'customer_company_name', 'Client SAS'),
        'tax_id' => fixtureValue($overrides, 'customer_tax_id', '987654321'),
    ]);
    $customer->setRelation('billingAddress', $buyerAddress);
    $customer->setRelation('shippingAddress', null);

    $lineTax = (new Tax)->forceFill([
        'name' => 'TVA 20%',
        'amount' => fixtureValue($overrides, 'line_tax_amount', 2000),
        'percent' => fixtureValue($overrides, 'line_tax_percent', 20),
    ]);

    $taxes = new Collection([$lineTax]);

    if (fixtureValue($overrides, 'line_tax_count', 1) > 1) {
        $taxes->push((new Tax)->forceFill([
            'name' => 'Second tax',
            'amount' => 100,
            'percent' => 1,
        ]));
    }

    $item = (new InvoiceItem)->forceFill([
        'name' => fixtureValue($overrides, 'item_name', 'Consulting'),
        'description' => fixtureValue($overrides, 'item_description', 'Development services'),
        'quantity' => fixtureValue($overrides, 'quantity', 1),
        'price' => fixtureValue($overrides, 'price', 10000),
        'tax' => fixtureValue($overrides, 'item_tax', 2000),
        'total' => fixtureValue($overrides, 'item_total', 12000),
    ]);
    $item->setRelation('taxes', $taxes);

    $invoiceTax = (new Tax)->forceFill([
        'name' => 'TVA 20%',
        'amount' => fixtureValue($overrides, 'invoice_tax_amount', 2000),
        'percent' => fixtureValue($overrides, 'invoice_tax_percent', 20),
    ]);

    $invoice = (new Invoice)->forceFill([
        'id' => fixtureValue($overrides, 'id', 42),
        'invoice_number' => fixtureValue($overrides, 'invoice_number', 'INV-2026-0001'),
        'invoice_date' => fixtureValue($overrides, 'invoice_date', '2026-07-08'),
        'due_date' => fixtureValue($overrides, 'due_date', '2026-08-07'),
        'sub_total' => fixtureValue($overrides, 'sub_total', 10000),
        'tax' => fixtureValue($overrides, 'invoice_tax', 2000),
        'total' => fixtureValue($overrides, 'total', 12000),
        'due_amount' => fixtureValue($overrides, 'due_amount', 12000),
    ]);
    $invoice->setRelation('company', $company);
    $invoice->setRelation('currency', $currency);
    $invoice->setRelation('customer', $customer);
    $invoice->setRelation('items', new Collection([$item]));
    $invoice->setRelation('taxes', new Collection([$invoiceTax]));

    return $invoice;
}

function fixtureValue(array $overrides, string $key, mixed $default): mixed
{
    return array_key_exists($key, $overrides) ? $overrides[$key] : $default;
}

function assertTrue(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function assertSameValue(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message.' Expected '.var_export($expected, true).', got '.var_export($actual, true).'.');
    }
}

function issuePaths(array $issues): array
{
    return array_map(fn (array $issue) => $issue['path'], $issues);
}

return [
    'maps a valid VAT-bearing B2B invoice to EN16931' => function (): void {
        $payload = (new InvoiceShelfInvoiceMapper)->mapToEn16931(mapperFixture());

        assertSameValue('INV-2026-0001', $payload['number'], 'Invoice number should map.');
        assertSameValue('EUR', $payload['currency_code'], 'Currency should map.');
        assertSameValue('100.00', $payload['totals']['total_without_vat'], 'Subtotal should map in major units.');
        assertSameValue('20.00', $payload['totals']['total_vat_amount']['value'], 'VAT total should map in major units.');
        assertSameValue('EUR', $payload['totals']['total_vat_amount']['currency_code'], 'VAT total should carry its currency.');
        assertSameValue('120.00', $payload['totals']['total_with_vat'], 'Total should map in major units.');
        assertSameValue('S1', $payload['process_control']['business_process_type'], 'Configured French billing framework should map.');
        assertSameValue('2026-07-08', $payload['delivery_information']['delivery_date'], 'Invoice date should be the delivery-date fallback.');
        assertSameValue(['PMT', 'PMD', 'AAB'], array_column($payload['notes'], 'subject_code'), 'French legal notes should use their required subject codes.');
        assertTrue(! array_key_exists('payment_instructions', $payload), 'An incomplete payment account must not be generated.');
        assertSameValue('FR00123456789', $payload['seller']['vat_identifier'], 'Seller VAT id should map.');
        assertSameValue('987654321', $payload['buyer']['legal_registration_identifier']['value'], 'Buyer SIREN/SIRET should map.');
        assertSameValue('S', $payload['vat_break_down'][0]['vat_category_code'], 'VAT-bearing invoice should use standard VAT category.');
        assertSameValue('20', $payload['vat_break_down'][0]['vat_category_rate'], 'VAT rate should map without trailing zeroes.');
    },

    'maps normal InvoiceShelf invoice-level VAT onto every invoice line' => function (): void {
        $invoice = mapperFixture([
            'item_tax' => 0,
            'item_total' => 10000,
            'line_tax_amount' => 0,
        ]);
        $invoice->items->first()->setRelation('taxes', new Collection);

        $payload = (new InvoiceShelfInvoiceMapper)->mapToEn16931($invoice);

        assertSameValue('100.00', $payload['lines'][0]['net_amount'], 'Invoice-level VAT must not be subtracted from the line net amount.');
        assertSameValue('20', $payload['lines'][0]['vat_information']['invoiced_item_vat_rate'], 'Invoice-level VAT rate should be applied to the line.');
        assertSameValue('100.00', $payload['vat_break_down'][0]['vat_category_taxable_amount'], 'Invoice subtotal should be the invoice-level taxable amount.');
        assertSameValue('20.00', $payload['vat_break_down'][0]['vat_category_tax_amount'], 'Invoice VAT should map to the breakdown.');
    },

    'rejects ambiguous multiple invoice-level VAT rates' => function (): void {
        $invoice = mapperFixture([
            'item_tax' => 0,
            'item_total' => 10000,
            'line_tax_amount' => 0,
            'invoice_tax' => 2100,
            'total' => 12100,
            'due_amount' => 12100,
        ]);
        $invoice->items->first()->setRelation('taxes', new Collection);
        $invoice->setRelation('taxes', new Collection([
            (new Tax)->forceFill(['name' => 'TVA 20%', 'amount' => 2000, 'percent' => 20]),
            (new Tax)->forceFill(['name' => 'TVA 1%', 'amount' => 100, 'percent' => 1]),
        ]));

        $issues = (new InvoiceShelfInvoiceMapper)->validateForEn16931($invoice);

        assertTrue(in_array('invoice.vat_break_down', issuePaths($issues), true), 'Ambiguous invoice-level rates should fail closed.');
    },

    'normalizes a buyer SIRET to SIREN for French legal and electronic identifiers' => function (): void {
        $payload = (new InvoiceShelfInvoiceMapper)->mapToEn16931(mapperFixture([
            'customer_tax_id' => '987 654 321 00019',
        ]));

        assertSameValue('987654321', $payload['buyer']['legal_registration_identifier']['value'], 'Buyer legal identifier should use SIREN.');
        assertSameValue('0225', $payload['buyer']['electronic_address']['scheme'], 'French electronic address should use scheme 0225.');
        assertSameValue('987654321', $payload['buyer']['electronic_address']['value'], 'Buyer electronic address should use SIREN.');
    },

    'rejects buyer identifiers that cannot produce a valid SIREN' => function (): void {
        $issues = (new InvoiceShelfInvoiceMapper)->validateForEn16931(mapperFixture([
            'customer_tax_id' => 'FR00123456789',
        ]));

        assertTrue(in_array('buyer.legal_registration_identifier.value', issuePaths($issues), true), 'Invalid buyer identifier should be reported.');
    },

    'maps zero VAT without inventing VAT exemption wording' => function (): void {
        $payload = (new InvoiceShelfInvoiceMapper)->mapToEn16931(mapperFixture([
            'line_tax_amount' => 0,
            'line_tax_percent' => 0,
            'item_tax' => 0,
            'item_total' => 10000,
            'invoice_tax_amount' => 0,
            'invoice_tax_percent' => 0,
            'invoice_tax' => 0,
            'total' => 10000,
            'due_amount' => 10000,
        ]));

        assertSameValue('Z', $payload['vat_break_down'][0]['vat_category_code'], 'Zero VAT category should use configured default.');
        assertTrue(! isset($payload['vat_break_down'][0]['vat_exemption_reason']), 'Zero VAT must not invent exemption wording.');
    },

    'reports missing buyer SIREN or SIRET' => function (): void {
        $issues = (new InvoiceShelfInvoiceMapper)->validateForEn16931(mapperFixture([
            'customer_tax_id' => null,
        ]));

        assertTrue(in_array('buyer.legal_registration_identifier.value', issuePaths($issues), true), 'Missing buyer legal id should be reported.');
    },

    'throws a structured exception when mapping invalid data' => function (): void {
        try {
            (new InvoiceShelfInvoiceMapper)->mapToEn16931(mapperFixture([
                'customer_tax_id' => null,
            ]));
        } catch (SuperPdpMappingException $e) {
            assertTrue(in_array('buyer.legal_registration_identifier.value', issuePaths($e->issues()), true), 'Exception should expose issue paths.');

            return;
        }

        throw new RuntimeException('Expected SuperPdpMappingException.');
    },

    'reports inconsistent invoice totals' => function (): void {
        $issues = (new InvoiceShelfInvoiceMapper)->validateForEn16931(mapperFixture([
            'total' => 12100,
        ]));

        assertTrue(in_array('invoice.totals.total_with_vat', issuePaths($issues), true), 'Total mismatch should be reported.');
    },

    'reports unsupported multiple taxes on one line' => function (): void {
        $issues = (new InvoiceShelfInvoiceMapper)->validateForEn16931(mapperFixture([
            'line_tax_count' => 2,
        ]));

        assertTrue(in_array('invoice.lines.1.vat_information', issuePaths($issues), true), 'Multiple taxes per line should be reported.');
    },

    'manual billing framework overrides the configured default' => function (): void {
        $payload = (new InvoiceShelfInvoiceMapper)->mapToEn16931(mapperFixture(), 'M1');

        assertSameValue('M1', $payload['process_control']['business_process_type'], 'Manual preparation should retain its selected billing framework.');
    },

    'reports missing French billing framework and legal notes before conversion' => function (): void {
        $invoice = mapperFixture();
        config([
            'superpdp.business_process_type' => null,
            'superpdp.recovery_costs_note' => null,
            'superpdp.late_payment_penalties_note' => '',
            'superpdp.early_payment_discount_note' => null,
        ]);

        $paths = issuePaths((new InvoiceShelfInvoiceMapper)->validateForEn16931($invoice));

        assertTrue(in_array('process_control.business_process_type', $paths, true), 'Missing billing framework should fail the local check.');
        assertTrue(in_array('notes.PMT', $paths, true), 'Missing recovery-cost note should fail the local check.');
        assertTrue(in_array('notes.PMD', $paths, true), 'Missing late-payment note should fail the local check.');
        assertTrue(in_array('notes.AAB', $paths, true), 'Missing early-payment note should fail the local check.');
    },
];
