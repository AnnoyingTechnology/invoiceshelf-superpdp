<?php

namespace Modules\SuperPdp\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Modules\SuperPdp\Exceptions\SuperPdpHttpException;
use Modules\SuperPdp\Exceptions\SuperPdpImportBlockedException;
use Modules\SuperPdp\Exceptions\SuperPdpMappingException;
use Modules\SuperPdp\Services\SuperPdpManualOperationsService;
use RuntimeException;
use Throwable;

class SuperPdpManualOperationsController extends Controller
{
    public function workspace(Request $request, SuperPdpManualOperationsService $service): JsonResponse
    {
        $companyId = $this->ownerCompany($request);
        $validated = $request->validate(['limit' => ['nullable', 'integer', 'min:1', 'max:100']]);

        return $this->operation(
            fn () => $service->workspace($companyId, (int) ($validated['limit'] ?? 50)),
            'Could not load the manual SUPER PDP workspace.',
        );
    }

    public function check(Request $request, int $invoice, SuperPdpManualOperationsService $service): JsonResponse
    {
        $companyId = $this->ownerCompany($request);
        $validated = $request->validate([
            'business_process_type' => ['nullable', 'string', Rule::in(config('superpdp.business_process_types', []))],
            'buyer_electronic_address' => ['nullable', 'string', 'max:255', 'regex:/^0225:\d{9}(?:_[^\s:]+)?$/'],
        ]);

        return $this->operation(
            fn () => $service->checkOutgoing(
                $companyId,
                $invoice,
                $validated['business_process_type'] ?? null,
                $validated['buyer_electronic_address'] ?? null,
            ),
            'Could not check this InvoiceShelf invoice.',
        );
    }

    public function prepare(Request $request, int $invoice, SuperPdpManualOperationsService $service): JsonResponse
    {
        $companyId = $this->ownerCompany($request);
        $validated = $request->validate([
            'format' => ['required', Rule::in(['cii', 'ubl', 'factur-x'])],
            'business_process_type' => ['nullable', 'string', Rule::in(config('superpdp.business_process_types', []))],
            'buyer_electronic_address' => ['nullable', 'string', 'max:255', 'regex:/^0225:\d{9}(?:_[^\s:]+)?$/'],
        ]);

        return $this->operation(
            fn () => $service->prepareOutgoing(
                $companyId,
                $invoice,
                $validated['format'],
                $validated['business_process_type'] ?? null,
                $validated['buyer_electronic_address'] ?? null,
            ),
            'Could not prepare and validate this invoice.',
        );
    }

    public function submit(Request $request, int $sync, SuperPdpManualOperationsService $service): JsonResponse
    {
        $companyId = $this->ownerCompany($request);
        $validated = $request->validate([
            'confirmation' => ['required', 'string', 'max:255'],
        ]);

        return $this->operation(
            fn () => $service->submitOutgoing($companyId, $sync, $validated['confirmation']),
            'Could not submit this invoice to SUPER PDP.',
        );
    }

    public function refresh(Request $request, int $sync, SuperPdpManualOperationsService $service): JsonResponse
    {
        $companyId = $this->ownerCompany($request);

        return $this->operation(
            fn () => $service->refreshLifecycle($companyId, $sync),
            'Could not refresh the SUPER PDP lifecycle.',
        );
    }

    public function detail(Request $request, int $sync, SuperPdpManualOperationsService $service): JsonResponse
    {
        $companyId = $this->ownerCompany($request);

        return $this->operation(
            fn () => $service->syncDetail($companyId, $sync),
            'Could not load the synchronization evidence.',
        );
    }

    public function artifact(Request $request, int $sync, string $kind, SuperPdpManualOperationsService $service)
    {
        $companyId = $this->ownerCompany($request);

        try {
            $artifact = $service->artifact($companyId, $sync, $kind);

            return response()->download(
                $artifact['path'],
                $artifact['name'],
                ['Content-Type' => $artifact['mime_type'], 'X-Content-Type-Options' => 'nosniff'],
            );
        } catch (Throwable $e) {
            report($e);

            return $this->error($e, 'Could not download the stored invoice artifact.');
        }
    }

    public function previewIncoming(Request $request, SuperPdpManualOperationsService $service): JsonResponse
    {
        $companyId = $this->ownerCompany($request);
        $validated = $request->validate(['limit' => ['nullable', 'integer', 'min:1', 'max:100']]);

        return $this->operation(
            fn () => $service->previewIncoming($companyId, (int) ($validated['limit'] ?? 50)),
            'Could not check SUPER PDP for incoming invoices.',
        );
    }

    public function receive(Request $request, int $remoteInvoice, SuperPdpManualOperationsService $service): JsonResponse
    {
        $companyId = $this->ownerCompany($request);

        return $this->operation(
            fn () => $service->receiveIncoming($companyId, $remoteInvoice),
            'Could not receive and stage this incoming invoice.',
        );
    }

    public function import(Request $request, int $sync, SuperPdpManualOperationsService $service): JsonResponse
    {
        $companyId = $this->ownerCompany($request);
        $validated = $request->validate([
            'expense_category_id' => ['required', 'integer', 'min:1'],
            'creator_id' => ['required', 'integer', 'min:1'],
        ]);

        return $this->operation(
            fn () => $service->importIncoming(
                $companyId,
                $sync,
                (int) $validated['expense_category_id'],
                (int) $validated['creator_id'],
            ),
            'Could not import this incoming invoice as an Expense.',
        );
    }

    private function ownerCompany(Request $request): int
    {
        abort_unless($request->user()?->isOwner(), 403);

        return (int) $request->header('company');
    }

    private function operation(callable $operation, string $fallback): JsonResponse
    {
        try {
            return response()->json($operation());
        } catch (Throwable $e) {
            report($e);

            return $this->error($e, $fallback);
        }
    }

    private function error(Throwable $e, string $fallback): JsonResponse
    {
        if ($e instanceof SuperPdpMappingException) {
            return response()->json([
                'message' => 'InvoiceShelf invoice is not ready for EN16931.',
                'issues' => $e->issues(),
            ], 422);
        }

        if ($e instanceof SuperPdpImportBlockedException) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        if ($e instanceof SuperPdpHttpException) {
            if ($e->status === 400) {
                return response()->json([
                    'message' => 'SUPER PDP rejected the prepared invoice.',
                    'issues' => $this->providerValidationIssues($e),
                ], 422);
            }

            return response()->json([
                'message' => 'SUPER PDP returned HTTP '.$e->status.'. The operation was not reported as successful.',
            ], 502);
        }

        if ($e instanceof RuntimeException && $this->isSafeOperationalMessage($e->getMessage())) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => $fallback], 500);
    }

    private function providerValidationIssues(SuperPdpHttpException $e): array
    {
        $body = json_decode($e->responseBody, true);
        $message = is_array($body) && is_string($body['message'] ?? null) ? $body['message'] : '';

        $issues = collect(preg_split('/\R/u', $message) ?: [])
            ->map(fn (string $line) => trim($line))
            ->filter(fn (string $line) => preg_match('/^(?:\[[A-Z0-9-]+\]|BR-[A-Z0-9-]+\/)/u', $line) === 1)
            ->map(function (string $line): array {
                $summary = preg_replace('/\s+at \/\*.*$/u', '', $line) ?: $line;

                return ['path' => 'superpdp.validation', 'message' => mb_substr($summary, 0, 500)];
            })
            ->take(10)
            ->values()
            ->all();

        if ($issues === [] && str_starts_with($message, 'pre-check:')) {
            return [[
                'path' => 'superpdp.pre_check',
                'message' => mb_substr($message, 0, 500),
            ]];
        }

        return $issues;
    }

    private function isSafeOperationalMessage(string $message): bool
    {
        foreach ([
            'Type the exact',
            'Only an outgoing',
            'Only an incoming',
            'This invoice has not',
            'SUPER PDP processing is paused',
            'SUPER PDP credentials are not',
            'Configured SUPER PDP company number',
            'The selected InvoiceShelf company',
            'The selected SUPER PDP invoice',
            'Incoming invoice does not belong',
            'Requested invoice artifact',
            'The stored invoice artifact',
        ] as $prefix) {
            if (str_starts_with($message, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
