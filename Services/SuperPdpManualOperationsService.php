<?php

namespace Modules\SuperPdp\Services;

use App\Models\Currency;
use App\Models\Customer;
use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\SuperPdp\Entities\SuperPdpInvoiceSync;
use Modules\SuperPdp\Exceptions\SuperPdpHttpException;
use RuntimeException;
use Throwable;

class SuperPdpManualOperationsService
{
    public function __construct(
        private readonly InvoiceShelfInvoiceMapper $mapper,
        private readonly SuperPdpOutgoingPreparationService $preparationService,
        private readonly SuperPdpOutgoingSubmissionService $submissionService,
        private readonly SuperPdpIncomingInvoiceService $incomingService,
        private readonly SuperPdpIncomingExpenseImporter $expenseImporter,
        private readonly SuperPdpSyncRepository $syncRepository,
        private readonly SuperPdpClient $client,
        private readonly SuperPdpAccountGuard $accountGuard,
    ) {}

    public function workspace(int $companyId, int $limit = 50): array
    {
        $this->assertSelectedCompany($companyId);
        $limit = min(max($limit, 1), 100);

        return [
            'outgoing' => $this->outgoingCandidates($companyId, $limit),
            'incoming' => $this->incomingRows($companyId, $limit),
            'import_options' => $this->importOptions($companyId),
        ];
    }

    public function checkOutgoing(
        int $companyId,
        int $invoiceId,
        ?string $businessProcessType = null,
        ?string $buyerElectronicAddress = null,
    ): array {
        $this->assertSelectedCompany($companyId);
        $invoice = $this->invoice($companyId, $invoiceId);
        $issues = $this->mapper->validateForEn16931($invoice, $businessProcessType);
        $recipientDirectory = null;

        if ($issues === []) {
            $recipientDirectory = $this->preparationService->recipientDirectoryStatus(
                $invoice,
                $businessProcessType,
                $buyerElectronicAddress,
            );
            $issues = array_merge($issues, $recipientDirectory['issues']);
        }

        return [
            'invoice' => $this->outgoingRow($invoice, $this->syncForInvoice($companyId, $invoiceId)),
            'valid' => $issues === [],
            'issues' => $issues,
            'recipient_directory' => $recipientDirectory,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    public function prepareOutgoing(
        int $companyId,
        int $invoiceId,
        string $format,
        ?string $businessProcessType = null,
        ?string $buyerElectronicAddress = null,
    ): array {
        $this->assertRemoteOperationReady($companyId);
        $invoice = $this->invoice($companyId, $invoiceId);
        $this->verifiedRemoteCompany();
        try {
            $sync = $this->preparationService->prepare(
                $invoice,
                $format,
                'manual',
                $businessProcessType,
                $buyerElectronicAddress,
            );
        } catch (Throwable $e) {
            $sync = $this->syncForInvoice($companyId, $invoiceId);

            if ($sync && ! $sync->submitted_at && ! $sync->superpdp_invoice_id) {
                $this->syncRepository->recordOutgoingFailure(
                    $sync,
                    'preparation_failed',
                    $this->safeFailureMessage($e),
                    ['source' => 'manual'],
                );
            }

            throw $e;
        }

        return $this->syncDetail($companyId, (int) $sync->id);
    }

    public function submitOutgoing(int $companyId, int $syncId, string $confirmation): array
    {
        $this->assertRemoteOperationReady($companyId);
        $sync = $this->sync($companyId, $syncId);

        if ($sync->direction !== 'out' || ! $sync->invoice_id) {
            throw new RuntimeException('Only an outgoing InvoiceShelf invoice can be submitted.');
        }

        $invoice = $this->invoice($companyId, (int) $sync->invoice_id);

        if (! hash_equals((string) $invoice->invoice_number, trim($confirmation))) {
            throw new RuntimeException('Type the exact InvoiceShelf invoice number to confirm submission.');
        }

        if ($sync->superpdp_invoice_id || $sync->submitted_at) {
            return $this->syncDetail($companyId, $syncId);
        }

        $this->verifiedRemoteCompany();
        try {
            $sync = $this->submissionService->submit($sync, $this->client, pollEvents: true);
        } catch (Throwable $e) {
            $fresh = $sync->fresh();

            if (! $fresh->submitted_at && ! $fresh->superpdp_invoice_id) {
                $this->syncRepository->recordOutgoingFailure(
                    $fresh,
                    'submission_failed',
                    $this->safeFailureMessage($e),
                    ['source' => 'manual'],
                );
            }

            throw $e;
        }

        return $this->syncDetail($companyId, (int) $sync->id);
    }

    public function refreshLifecycle(int $companyId, int $syncId): array
    {
        $this->assertRemoteOperationReady($companyId);
        $sync = $this->sync($companyId, $syncId);

        if (! $sync->superpdp_invoice_id) {
            throw new RuntimeException('This invoice has not been sent to SUPER PDP yet.');
        }

        $this->verifiedRemoteCompany();
        $events = $this->client->listInvoiceEvents(
            (int) $sync->superpdp_invoice_id,
            $sync->last_event_id ? (int) $sync->last_event_id : null,
        );
        $this->syncRepository->recordEvents($sync, $events);

        return $this->syncDetail($companyId, $syncId);
    }

    public function previewIncoming(int $companyId, int $limit = 50): array
    {
        $this->assertRemoteOperationReady($companyId);
        $this->verifiedRemoteCompany();
        $page = $this->client->listInvoices(direction: 'in', limit: min(max($limit, 1), 100), order: 'desc');
        $existing = SuperPdpInvoiceSync::query()
            ->where('company_id', $companyId)
            ->where('direction', 'in')
            ->whereIn('superpdp_invoice_id', collect($page['data'] ?? [])->pluck('id')->filter()->all())
            ->get()
            ->keyBy(fn (SuperPdpInvoiceSync $sync) => (int) $sync->superpdp_invoice_id);

        return [
            'rows' => collect($page['data'] ?? [])
                ->filter(fn (array $invoice) => isset($invoice['id']) && ($invoice['direction'] ?? null) === 'in')
                ->map(fn (array $invoice) => $this->remoteIncomingRow(
                    $invoice,
                    $existing->get((int) $invoice['id']),
                ))
                ->values()
                ->all(),
            'has_more' => (bool) (($page['has_after'] ?? false) || ($page['has_before'] ?? false)),
            'checked_at' => now()->toIso8601String(),
        ];
    }

    public function receiveIncoming(int $companyId, int $remoteInvoiceId): array
    {
        $this->assertRemoteOperationReady($companyId);
        $this->verifiedRemoteCompany();
        $envelope = $this->client->getInvoice($remoteInvoiceId, 'en16931');

        if ((int) ($envelope['id'] ?? 0) !== $remoteInvoiceId || ($envelope['direction'] ?? null) !== 'in') {
            throw new RuntimeException('The selected SUPER PDP invoice is not an incoming invoice.');
        }

        $sync = $this->syncRepository->recordIncomingInvoice($envelope);

        if ((int) $sync->company_id !== $companyId) {
            throw new RuntimeException('Incoming invoice does not belong to the selected InvoiceShelf company.');
        }

        try {
            $sync = $this->incomingService->stage($sync, $envelope);
        } catch (Throwable $e) {
            $this->syncRepository->recordIncomingFailure($sync->fresh(), $this->safeFailureMessage($e));

            throw $e;
        }

        return $this->syncDetail($companyId, (int) $sync->id);
    }

    public function importIncoming(
        int $companyId,
        int $syncId,
        int $categoryId,
        int $creatorId,
    ): array {
        $this->assertManualProcessingEnabled();
        $this->assertSelectedCompany($companyId);
        $sync = $this->sync($companyId, $syncId);

        if ($sync->direction !== 'in') {
            throw new RuntimeException('Only an incoming invoice can be imported as an Expense.');
        }

        $sync = $this->expenseImporter->import($sync, $companyId, $categoryId, $creatorId);

        return $this->syncDetail($companyId, (int) $sync->id);
    }

    public function syncDetail(int $companyId, int $syncId): array
    {
        $sync = $this->sync($companyId, $syncId);
        $sync->load(['events' => fn ($query) => $query->orderBy('occurred_at')->orderBy('id')]);
        $metadata = $sync->metadata ?? [];
        $summary = $metadata['incoming']['summary'] ?? [];
        $validation = $metadata['validation'] ?? [];

        return [
            'id' => (int) $sync->id,
            'direction' => $sync->direction,
            'invoice_id' => $sync->invoice_id ? (int) $sync->invoice_id : null,
            'expense_id' => $sync->expense_id ? (int) $sync->expense_id : null,
            'superpdp_invoice_id' => $sync->superpdp_invoice_id ? (int) $sync->superpdp_invoice_id : null,
            'invoice_number' => $sync->direction === 'out'
                ? ($metadata['prepared']['invoice_number'] ?? $sync->invoice?->invoice_number)
                : ($summary['number'] ?? null),
            'counterparty' => $sync->direction === 'out'
                ? ($sync->invoice?->customer?->company_name ?: $sync->invoice?->customer?->name)
                : ($summary['seller_name'] ?? null),
            'status' => $sync->status,
            'remote_status' => $sync->remote_status,
            'status_codes' => array_values($sync->status_codes ?? []),
            'last_error' => $sync->last_error ? Str::limit($sync->last_error, 500) : null,
            'submitted_at' => $sync->submitted_at?->toIso8601String(),
            'recipient_address' => $sync->direction === 'out'
                ? ($metadata['prepared']['buyer_electronic_address'] ?? null)
                : null,
            'submission' => [
                'provider_pre_check_bypassed' => (bool) ($metadata['submission']['provider_pre_check_bypassed'] ?? false),
            ],
            'last_synced_at' => $sync->last_synced_at?->toIso8601String(),
            'updated_at' => $sync->updated_at?->toIso8601String(),
            'summary' => $this->safeIncomingSummary($summary),
            'validation' => [
                'available' => array_key_exists('passed', $validation),
                'passed' => $validation['passed'] ?? null,
                'validated_at' => $validation['validated_at'] ?? null,
                'reports' => $this->safeValidationReports($validation['report'] ?? []),
            ],
            'artifacts' => $this->artifactManifest($sync),
            'events' => $sync->events->map(fn ($event) => [
                'id' => (int) $event->id,
                'status_code' => $event->status_code,
                'occurred_at' => $event->occurred_at?->toIso8601String(),
            ])->all(),
        ];
    }

    public function artifact(int $companyId, int $syncId, string $kind): array
    {
        $sync = $this->sync($companyId, $syncId);
        $metadata = $sync->metadata ?? [];

        if ($sync->direction === 'out' && $kind === 'en16931') {
            $artifact = [
                'path' => $metadata['prepared']['json_path'] ?? null,
                'hash' => $metadata['prepared']['json_artifact_hash'] ?? null,
                'mime_type' => 'application/json',
                'extension' => 'json',
                'root' => config('superpdp.outgoing_artifact_path'),
            ];
        } elseif ($sync->direction === 'out' && $kind === 'invoice_pdf') {
            $artifact = [
                'path' => $metadata['prepared']['invoice_pdf_path'] ?? null,
                'hash' => $metadata['prepared']['invoice_pdf_hash'] ?? null,
                'mime_type' => 'application/pdf',
                'extension' => 'pdf',
                'root' => config('superpdp.outgoing_artifact_path'),
            ];
        } elseif ($sync->direction === 'out' && $kind === 'converted') {
            $format = $metadata['converted']['format'] ?? null;
            $artifact = [
                'path' => $metadata['converted']['artifact_path'] ?? null,
                'hash' => $metadata['converted']['artifact_hash'] ?? null,
                'mime_type' => $format === 'factur-x' ? 'application/pdf' : 'application/xml',
                'extension' => $format === 'factur-x' ? 'pdf' : 'xml',
                'root' => config('superpdp.outgoing_artifact_path'),
            ];
        } elseif ($sync->direction === 'in' && in_array($kind, ['en16931', 'factur_x'], true)) {
            $stored = $metadata['incoming']['artifacts'][$kind] ?? [];
            $artifact = [
                'path' => $stored['path'] ?? null,
                'hash' => $stored['hash'] ?? null,
                'mime_type' => $kind === 'factur_x' ? 'application/pdf' : 'application/json',
                'extension' => $kind === 'factur_x' ? 'pdf' : 'json',
                'root' => config('superpdp.incoming_artifact_path'),
            ];
        } else {
            throw new RuntimeException('Requested invoice artifact is not available.');
        }

        $path = $this->verifiedArtifactPath($artifact);
        $number = $this->safeFileSegment((string) ($this->syncDetail($companyId, $syncId)['invoice_number'] ?: 'invoice-'.$syncId));

        return [
            'path' => $path,
            'mime_type' => $artifact['mime_type'],
            'name' => $number.'-'.$kind.'.'.$artifact['extension'],
        ];
    }

    private function outgoingCandidates(int $companyId, int $limit): array
    {
        $invoices = Invoice::query()
            ->where('company_id', $companyId)
            ->whereIn('status', [Invoice::STATUS_SENT, Invoice::STATUS_VIEWED, Invoice::STATUS_COMPLETED])
            ->latest('invoice_date')
            ->latest('id')
            ->limit($limit)
            ->get();
        $customers = Customer::query()
            ->whereIn('id', $invoices->pluck('customer_id')->filter()->unique())
            ->get()
            ->keyBy('id');
        $currencies = Currency::query()
            ->whereIn('id', $invoices->pluck('currency_id')->filter()->unique())
            ->get()
            ->keyBy('id');
        $invoices->each(function (Invoice $invoice) use ($customers, $currencies): void {
            $invoice->setRelation('customer', $customers->get($invoice->customer_id));
            $invoice->setRelation('currency', $currencies->get($invoice->currency_id));
        });
        $syncs = SuperPdpInvoiceSync::query()
            ->where('company_id', $companyId)
            ->where('direction', 'out')
            ->whereIn('invoice_id', $invoices->pluck('id'))
            ->get()
            ->keyBy(fn (SuperPdpInvoiceSync $sync) => (int) $sync->invoice_id);

        return $invoices
            ->map(fn (Invoice $invoice) => $this->outgoingRow($invoice, $syncs->get((int) $invoice->id)))
            ->all();
    }

    private function outgoingRow(Invoice $invoice, ?SuperPdpInvoiceSync $sync): array
    {
        return [
            'id' => (int) $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'invoice_date' => $invoice->invoice_date ? Carbon::parse($invoice->invoice_date)->toDateString() : null,
            'customer' => $invoice->customer?->company_name ?: $invoice->customer?->name,
            'status' => $invoice->status,
            'total' => (int) $invoice->total,
            'currency' => $invoice->currency?->code,
            'sync' => $sync ? $this->compactSync($sync) : null,
        ];
    }

    private function incomingRows(int $companyId, int $limit): array
    {
        return SuperPdpInvoiceSync::query()
            ->where('company_id', $companyId)
            ->where('direction', 'in')
            ->latest('updated_at')
            ->limit($limit)
            ->get()
            ->map(fn (SuperPdpInvoiceSync $sync) => $this->syncDetail($companyId, (int) $sync->id))
            ->all();
    }

    private function importOptions(int $companyId): array
    {
        return [
            'categories' => ExpenseCategory::query()
                ->where('company_id', $companyId)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (ExpenseCategory $category) => ['id' => (int) $category->id, 'name' => $category->name])
                ->all(),
            'creators' => User::query()
                ->without('currency')
                ->whereHas('companies', fn ($query) => $query->where('companies.id', $companyId))
                ->orderBy('name')
                ->get(['users.id', 'users.name'])
                ->map(fn (User $user) => ['id' => (int) $user->id, 'name' => $user->name])
                ->all(),
        ];
    }

    private function remoteIncomingRow(array $invoice, ?SuperPdpInvoiceSync $sync): array
    {
        $enInvoice = $invoice['en_invoice'] ?? [];
        $events = collect($invoice['events'] ?? [])->sortBy('id');
        $lastEvent = $events->last();

        return [
            'id' => (int) $invoice['id'],
            'invoice_number' => $enInvoice['number'] ?? $invoice['number'] ?? null,
            'issue_date' => $enInvoice['issue_date'] ?? $invoice['created_at'] ?? null,
            'seller' => $enInvoice['seller']['name'] ?? null,
            'total' => $enInvoice['totals']['total_with_vat'] ?? null,
            'currency' => $enInvoice['currency_code'] ?? null,
            'remote_status' => is_array($lastEvent) ? ($lastEvent['status_code'] ?? null) : null,
            'sync' => $sync ? $this->compactSync($sync) : null,
        ];
    }

    private function compactSync(SuperPdpInvoiceSync $sync): array
    {
        return [
            'id' => (int) $sync->id,
            'status' => $sync->status,
            'remote_status' => $sync->remote_status,
            'superpdp_invoice_id' => $sync->superpdp_invoice_id ? (int) $sync->superpdp_invoice_id : null,
            'expense_id' => $sync->expense_id ? (int) $sync->expense_id : null,
            'submitted_at' => $sync->submitted_at?->toIso8601String(),
            'last_error' => $sync->last_error ? Str::limit($sync->last_error, 500) : null,
        ];
    }

    private function artifactManifest(SuperPdpInvoiceSync $sync): array
    {
        $metadata = $sync->metadata ?? [];
        $kinds = $sync->direction === 'out' ? ['en16931', 'invoice_pdf', 'converted'] : ['en16931', 'factur_x'];

        return collect($kinds)->mapWithKeys(function (string $kind) use ($sync, $metadata): array {
            if ($sync->direction === 'out' && $kind === 'en16931') {
                $path = $metadata['prepared']['json_path'] ?? null;
                $hash = $metadata['prepared']['json_artifact_hash'] ?? null;
                $format = 'en16931-json';
            } elseif ($sync->direction === 'out' && $kind === 'invoice_pdf') {
                $path = $metadata['prepared']['invoice_pdf_path'] ?? null;
                $hash = $metadata['prepared']['invoice_pdf_hash'] ?? null;
                $format = 'InvoiceShelf PDF';
            } elseif ($sync->direction === 'out') {
                $path = $metadata['converted']['artifact_path'] ?? null;
                $hash = $metadata['converted']['artifact_hash'] ?? null;
                $format = $metadata['converted']['format'] ?? null;
            } else {
                $path = $metadata['incoming']['artifacts'][$kind]['path'] ?? null;
                $hash = $metadata['incoming']['artifacts'][$kind]['hash'] ?? null;
                $format = $kind === 'factur_x' ? 'factur-x' : 'en16931-json';
            }

            return [$kind => [
                'available' => $this->isIntactArtifact($path, $hash),
                'format' => $format,
                'hash' => $hash,
            ]];
        })->all();
    }

    private function safeIncomingSummary(array $summary): array
    {
        return collect($summary)->only([
            'number',
            'issue_date',
            'payment_due_date',
            'currency_code',
            'total_with_vat',
            'seller_name',
            'type_code',
        ])->all();
    }

    private function safeValidationReports(array $report): array
    {
        return collect($report['data'] ?? [])
            ->filter(fn ($item) => is_array($item))
            ->take(20)
            ->map(function (array $item): array {
                $name = collect(['name', 'title', 'validator', 'type', 'format'])
                    ->map(fn (string $key) => $item[$key] ?? null)
                    ->first(fn ($value) => is_scalar($value) && (string) $value !== '');
                $messages = collect(['errors', 'warnings', 'messages', 'details', 'violations'])
                    ->flatMap(fn (string $key) => $this->validationMessages($item[$key] ?? []))
                    ->filter()
                    ->unique()
                    ->take(50)
                    ->values()
                    ->all();

                return [
                    'name' => $name ? Str::limit((string) $name, 120) : 'Validation report',
                    'passed' => ($item['is_valid'] ?? false) === true,
                    'messages' => $messages,
                ];
            })
            ->values()
            ->all();
    }

    private function validationMessages(mixed $value, int $depth = 0): array
    {
        if ($depth > 4) {
            return [];
        }

        if (is_string($value) || is_numeric($value)) {
            return [Str::limit((string) $value, 500)];
        }

        if (! is_array($value)) {
            return [];
        }

        $preferred = collect(['message', 'description', 'detail', 'code', 'rule'])
            ->filter(fn (string $key) => isset($value[$key]) && is_scalar($value[$key]))
            ->map(fn (string $key) => (string) $value[$key])
            ->filter()
            ->implode(' — ');

        if ($preferred !== '') {
            return [Str::limit($preferred, 500)];
        }

        return collect($value)
            ->flatMap(fn ($item) => $this->validationMessages($item, $depth + 1))
            ->all();
    }

    private function invoice(int $companyId, int $invoiceId): Invoice
    {
        return Invoice::query()
            ->where('company_id', $companyId)
            ->whereKey($invoiceId)
            ->firstOrFail();
    }

    private function sync(int $companyId, int $syncId): SuperPdpInvoiceSync
    {
        $sync = SuperPdpInvoiceSync::query()
            ->where('company_id', $companyId)
            ->whereKey($syncId)
            ->firstOrFail();

        if ($sync->invoice_id) {
            $sync->load('invoice.customer');
        }

        return $sync;
    }

    private function syncForInvoice(int $companyId, int $invoiceId): ?SuperPdpInvoiceSync
    {
        return SuperPdpInvoiceSync::query()
            ->where('company_id', $companyId)
            ->where('direction', 'out')
            ->where('invoice_id', $invoiceId)
            ->first();
    }

    private function verifiedRemoteCompany(): void
    {
        $this->accountGuard->verifiedSession();
        $this->accountGuard->company(allowProduction: true);
    }

    private function assertRemoteOperationReady(int $companyId): void
    {
        $this->assertManualProcessingEnabled();
        $this->assertSelectedCompany($companyId);

        if (! config('superpdp.access_token') && (! config('superpdp.client_id') || ! config('superpdp.client_secret'))) {
            throw new RuntimeException('SUPER PDP credentials are not configured on the server.');
        }
    }

    private function assertManualProcessingEnabled(): void
    {
        if (! config('superpdp.enabled')) {
            throw new RuntimeException('SUPER PDP processing is paused on the server.');
        }
    }

    private function assertSelectedCompany(int $companyId): void
    {
        $configuredCompanyId = (int) config('superpdp.invoiceshelf_company_id');

        if ($configuredCompanyId <= 0 || $configuredCompanyId !== $companyId) {
            throw new RuntimeException('The selected InvoiceShelf company is not the company configured for SUPER PDP.');
        }
    }

    private function verifiedArtifactPath(array $artifact): string
    {
        $path = isset($artifact['path']) ? realpath((string) $artifact['path']) : false;
        $root = isset($artifact['root']) ? realpath((string) $artifact['root']) : false;
        $expectedHash = (string) ($artifact['hash'] ?? '');

        if ($path === false || $root === false || ! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('The stored invoice artifact is not available.');
        }

        if ($path !== $root && ! str_starts_with($path, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('The stored invoice artifact is outside the configured storage directory.');
        }

        $actualHash = hash_file('sha256', $path);

        if ($expectedHash === '' || $actualHash === false || ! hash_equals($expectedHash, $actualHash)) {
            throw new RuntimeException('The stored invoice artifact failed its integrity check.');
        }

        return $path;
    }

    private function isIntactArtifact(mixed $path, mixed $hash): bool
    {
        if (! is_string($path) || ! is_string($hash) || $path === '' || $hash === '' || ! is_readable($path)) {
            return false;
        }

        $actual = hash_file('sha256', $path);

        return is_string($actual) && hash_equals($hash, $actual);
    }

    private function safeFileSegment(string $value): string
    {
        $value = preg_replace('/[^A-Za-z0-9._-]+/', '-', $value) ?: 'invoice';

        return trim($value, '.-_') ?: 'invoice';
    }

    private function safeFailureMessage(Throwable $e): string
    {
        if (! $e instanceof SuperPdpHttpException) {
            return Str::limit($e->getMessage(), 1000);
        }

        $body = json_decode($e->responseBody, true);
        $message = is_array($body) && is_string($body['message'] ?? null) ? trim($body['message']) : '';

        return str_starts_with($message, 'pre-check:')
            ? Str::limit($message, 1000)
            : 'SUPER PDP returned HTTP '.$e->status.'.';
    }
}
