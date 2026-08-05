<?php

namespace Modules\SuperPdp\Services;

class SuperPdpIncomingPollService
{
    public function __construct(
        private readonly SuperPdpClient $client,
        private readonly SuperPdpSyncRepository $syncRepository,
    ) {}

    public function poll(int $limit, ?int $startingAfterId = null, bool $record = true): array
    {
        $targetCount = min(max($limit, 1), 1000);
        $incoming = [];
        $syncIds = [];
        $lastSeenId = $startingAfterId;
        $hasAfter = false;

        do {
            $page = $this->client->listInvoices(direction: 'in', startingAfterId: $lastSeenId, limit: 1000);
            $items = $page['data'] ?? [];
            $hasAfter = (bool) ($page['has_after'] ?? false);

            foreach ($items as $invoice) {
                if (empty($invoice['id'])) {
                    continue;
                }

                $lastSeenId = max((int) ($lastSeenId ?? 0), (int) $invoice['id']);

                if (($invoice['direction'] ?? null) !== 'in') {
                    continue;
                }

                $incoming[] = $invoice;

                if ($record) {
                    $syncIds[] = (int) $this->syncRepository->recordIncomingInvoice($invoice)->id;
                }

                if (count($incoming) >= $targetCount) {
                    break 2;
                }
            }
        } while ($hasAfter && $items !== []);

        if ($record) {
            $this->syncRepository->advanceIncomingCursor($lastSeenId, [
                'last_polled_at' => now()->toISOString(),
                'has_after' => $hasAfter,
            ]);
        }

        return [
            'invoices' => $incoming,
            'sync_ids' => $syncIds,
            'last_seen_id' => $lastSeenId,
            'has_after' => $hasAfter,
        ];
    }
}
