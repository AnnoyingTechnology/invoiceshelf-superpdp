<?php

use GuzzleHttp\Client as DirectoryGuzzleClient;
use GuzzleHttp\Handler\MockHandler as DirectoryMockHandler;
use GuzzleHttp\HandlerStack as DirectoryHandlerStack;
use GuzzleHttp\Middleware as DirectoryMiddleware;
use GuzzleHttp\Psr7\Response as DirectoryResponse;
use Modules\SuperPdp\Exceptions\SuperPdpMappingException;
use Modules\SuperPdp\Services\SuperPdpClient;
use Modules\SuperPdp\Services\SuperPdpRecipientDirectoryService;

function recipientDirectoryService(array $entries, array &$history): SuperPdpRecipientDirectoryService
{
    $mock = new DirectoryMockHandler([
        new DirectoryResponse(200, ['Content-Type' => 'application/json'], json_encode([
            'data' => $entries,
        ], JSON_THROW_ON_ERROR)),
    ]);
    $stack = DirectoryHandlerStack::create($mock);
    $history = [];
    $stack->push(DirectoryMiddleware::history($history));
    $client = new SuperPdpClient([
        'base_url' => 'https://api.superpdp.test',
        'access_token' => 'must-not-be-used',
    ], new DirectoryGuzzleClient([
        'base_uri' => 'https://api.superpdp.test',
        'handler' => $stack,
        'http_errors' => false,
    ]));

    return new SuperPdpRecipientDirectoryService($client);
}

return [
    'recipient directory resolves a sole active suffixed address without authentication' => function (): void {
        $history = [];
        $service = recipientDirectoryService([[
            'identifier' => '0225:807465059_TREEZORSAS',
            'is_active' => true,
        ]], $history);

        $address = $service->resolve('807465059');
        parse_str($history[0]['request']->getUri()->getQuery(), $query);

        assertSameValue(['scheme' => '0225', 'value' => '807465059_TREEZORSAS'], $address, 'The sole active routed address should be selected.');
        assertSameValue('/v1.beta/french_directory/entries', $history[0]['request']->getUri()->getPath(), 'Resolution should use the public French directory endpoint.');
        assertSameValue('807465059', $query['number'] ?? null, 'Directory lookup should use the buyer SIREN.');
        assertSameValue('', $history[0]['request']->getHeaderLine('Authorization'), 'Public directory lookup should not send credentials.');
    },

    'recipient directory prefers an active bare SIREN address among multiple entries' => function (): void {
        $history = [];
        $service = recipientDirectoryService([
            ['identifier' => '0225:123456789_BRANCH', 'is_active' => true],
            ['identifier' => '0225:123456789', 'is_active' => true],
        ], $history);

        assertSameValue('123456789', $service->resolve('123456789')['value'], 'An active bare SIREN address should be deterministic.');
    },

    'recipient directory requires a deliberate choice when several suffixed addresses are active' => function (): void {
        $history = [];
        $service = recipientDirectoryService([
            ['identifier' => '0225:123456789_ACCOUNTS', 'is_active' => true],
            ['identifier' => '0225:123456789_PARIS', 'is_active' => true],
        ], $history);
        $status = $service->check('123456789');

        assertSameValue(null, $status['selected'], 'Ambiguous recipient routing must not pick an arbitrary address.');
        assertSameValue(2, count($status['entries']), 'Active options should be returned to the operator interface.');

        $chosenHistory = [];
        $chosenService = recipientDirectoryService([
            ['identifier' => '0225:123456789_ACCOUNTS', 'is_active' => true],
            ['identifier' => '0225:123456789_PARIS', 'is_active' => true],
        ], $chosenHistory);
        assertSameValue('123456789_PARIS', $chosenService->resolve('123456789', '0225:123456789_PARIS')['value'], 'An active operator choice should resolve.');
    },

    'recipient directory blocks a buyer without an active address' => function (): void {
        $history = [];
        $service = recipientDirectoryService([
            ['identifier' => '0225:123456789_OLD', 'is_active' => false],
        ], $history);

        try {
            $service->resolve('123456789');
        } catch (SuperPdpMappingException $e) {
            assertSameValue('buyer.electronic_address.value', $e->issues()[0]['path'], 'Missing routing should be a structured mapping issue.');
            assertTrue(str_contains($e->issues()[0]['message'], 'not active yet'), 'An inactive registration should be distinguished from a missing registration.');

            return;
        }

        throw new RuntimeException('Expected missing active recipient address to block preparation.');
    },
];
