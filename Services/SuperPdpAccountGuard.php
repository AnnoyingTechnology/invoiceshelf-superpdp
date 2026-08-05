<?php

namespace Modules\SuperPdp\Services;

use RuntimeException;

class SuperPdpAccountGuard
{
    public function __construct(private readonly SuperPdpClient $client) {}

    public function verifiedSession(): array
    {
        $session = $this->client->getCurrentSession();

        if (($session['company_verification_status'] ?? null) !== 'verified') {
            throw new RuntimeException('SUPER PDP company is not verified for this OAuth session.');
        }

        return $session;
    }

    public function company(bool $allowProduction = false): array
    {
        $company = $this->client->getCurrentCompany();

        if (! $allowProduction && ($company['env'] ?? null) !== 'sandbox') {
            throw new RuntimeException('Refusing to run against non-sandbox SUPER PDP company without explicit production approval.');
        }

        $expectedNumber = preg_replace('/\D+/', '', (string) config('superpdp.company_number'));
        $remoteNumber = preg_replace('/\D+/', '', (string) ($company['number'] ?? ''));

        if ($expectedNumber !== '' && $remoteNumber !== '' && ! hash_equals($expectedNumber, $remoteNumber)) {
            throw new RuntimeException('Configured SUPER PDP company number does not match the authenticated remote company.');
        }

        return $company;
    }
}
