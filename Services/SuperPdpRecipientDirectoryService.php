<?php

namespace Modules\SuperPdp\Services;

use Modules\SuperPdp\Exceptions\SuperPdpMappingException;

class SuperPdpRecipientDirectoryService
{
    public function __construct(private readonly SuperPdpClient $client) {}

    public function check(string $siren, ?string $requestedIdentifier = null): array
    {
        $directoryEntries = collect($this->client->listFrenchDirectoryEntries($siren)['data'] ?? [])
            ->filter(fn ($entry) => is_array($entry)
                && is_string($entry['identifier'] ?? null)
                && $this->belongsToSiren($entry['identifier'], $siren));
        $entries = $directoryEntries
            ->filter(fn (array $entry) => ($entry['is_active'] ?? false) === true)
            ->pluck('identifier')
            ->unique()
            ->sort()
            ->values();
        $requestedIdentifier = trim((string) $requestedIdentifier);
        $selected = null;
        $issues = [];

        if ($requestedIdentifier !== '') {
            if ($entries->contains($requestedIdentifier)) {
                $selected = $requestedIdentifier;
            } else {
                $issues[] = $this->issue('The selected recipient address is not an active directory entry for this buyer.');
            }
        } elseif ($entries->contains('0225:'.$siren)) {
            $selected = '0225:'.$siren;
        } elseif ($entries->count() === 1) {
            $selected = $entries->first();
        } elseif ($entries->isEmpty()) {
            $issues[] = $this->issue($directoryEntries->isEmpty()
                ? 'The buyer has no French electronic-invoicing directory address.'
                : 'The buyer has a French electronic-invoicing directory address, but it is not active yet.');
        } else {
            $issues[] = $this->issue('The buyer has multiple active directory addresses. Select the intended recipient address and check again.');
        }

        return [
            'siren' => $siren,
            'selected' => $selected,
            'entries' => $entries->all(),
            'issues' => $issues,
        ];
    }

    public function resolve(string $siren, ?string $requestedIdentifier = null): array
    {
        $status = $this->check($siren, $requestedIdentifier);

        if ($status['issues'] !== [] || ! is_string($status['selected'])) {
            throw new SuperPdpMappingException($status['issues']);
        }

        [$scheme, $value] = explode(':', $status['selected'], 2);

        return ['scheme' => $scheme, 'value' => $value];
    }

    private function belongsToSiren(string $identifier, string $siren): bool
    {
        return strlen($identifier) <= 255
            && preg_match('/^0225:'.preg_quote($siren, '/').'(?:_[^\s:]+)?$/u', $identifier) === 1;
    }

    private function issue(string $message): array
    {
        return [
            'path' => 'buyer.electronic_address.value',
            'message' => $message,
            'context' => [],
        ];
    }
}
