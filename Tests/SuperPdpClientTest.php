<?php

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Psr7\Response;
use Modules\SuperPdp\Exceptions\SuperPdpHttpException;
use Modules\SuperPdp\Services\SuperPdpClient;
use Psr\Http\Message\RequestInterface;

function superPdpClientWithHistory(array $responses, array &$history): SuperPdpClient
{
    $mock = new MockHandler($responses);
    $stack = HandlerStack::create($mock);
    $history = [];
    $stack->push(Middleware::history($history));

    $http = new GuzzleClient([
        'base_uri' => 'https://api.superpdp.test',
        'handler' => $stack,
        'http_errors' => false,
    ]);

    return new SuperPdpClient([
        'base_url' => 'https://api.superpdp.test',
        'access_token' => 'test-token',
    ], $http);
}

return [
    'lists invoices with the native direction query parameter' => function (): void {
        $history = [];
        $client = superPdpClientWithHistory([
            new Response(200, ['Content-Type' => 'application/json'], '{"data":[],"has_after":false}'),
        ], $history);

        $client->listInvoices(direction: 'in', startingAfterId: 123, limit: 25, order: 'desc');

        assertSameValue(1, count($history), 'Listing invoices should send exactly one HTTP request.');

        $request = $history[0]['request'];
        parse_str($request->getUri()->getQuery(), $query);

        assertSameValue('/v1.beta/invoices', $request->getUri()->getPath(), 'Invoice listing should hit the documented endpoint.');
        assertSameValue('in', $query['direction'] ?? null, 'Invoice listing should delegate direction filtering to SUPER PDP.');
        assertSameValue('123', $query['starting_after_id'] ?? null, 'Invoice listing should retain cursor pagination.');
        assertSameValue('25', $query['limit'] ?? null, 'Invoice listing should retain the requested page size.');
        assertSameValue('desc', $query['order'] ?? null, 'Invoice listing should retain the requested order.');
    },

    'converts EN16931 JSON to CII without authenticating the conversion request' => function (): void {
        $history = [];
        $client = superPdpClientWithHistory([
            new Response(200, ['Content-Type' => 'application/xml'], '<?xml version="1.0"?><Invoice/>'),
        ], $history);

        $file = $client->convertInvoiceJson(['number' => 'INV-2026-0001'], 'cii');

        assertSameValue('xml', $file->extension, 'CII conversion should be stored as XML.');
        assertSameValue('application/xml', $file->contentType, 'CII conversion should keep the response content type.');
        assertSameValue(1, count($history), 'Conversion should send exactly one HTTP request.');

        $request = $history[0]['request'];
        parse_str($request->getUri()->getQuery(), $query);

        assertSameValue('POST', $request->getMethod(), 'Conversion should use POST.');
        assertSameValue('/v1.beta/invoices/convert', $request->getUri()->getPath(), 'Conversion should hit the documented endpoint.');
        assertSameValue(['from' => 'en16931', 'to' => 'cii'], $query, 'Conversion query should declare source and target formats.');
        assertSameValue('application/json', $request->getHeaderLine('Content-Type'), 'Conversion should upload EN16931 JSON.');
        assertSameValue('application/xml', $request->getHeaderLine('Accept'), 'CII conversion should request XML.');
        assertSameValue('', $request->getHeaderLine('Authorization'), 'OpenAPI marks conversion as unauthenticated; the request should not carry a bearer token.');
        assertSameValue('{"number":"INV-2026-0001"}', (string) $request->getBody(), 'Conversion should send compact JSON.');
    },

    'converts EN16931 JSON to Factur-X when SUPER PDP returns a PDF' => function (): void {
        $history = [];
        $client = superPdpClientWithHistory([
            new Response(200, ['Content-Type' => 'application/pdf'], '%PDF-1.7 example'),
        ], $history);

        $file = $client->convertInvoiceJson(['number' => 'INV-2026-0001'], 'factur-x');
        $request = $history[0]['request'];

        assertSameValue('pdf', $file->extension, 'Factur-X conversion should be stored as PDF.');
        assertSameValue('application/pdf', $request->getHeaderLine('Accept'), 'Factur-X conversion should request PDF.');
    },

    'rejects conversion responses that do not match the requested artifact type' => function (): void {
        $history = [];
        $client = superPdpClientWithHistory([
            new Response(200, ['Content-Type' => 'application/xml'], 'not xml'),
        ], $history);

        try {
            $client->convertInvoiceJson(['number' => 'INV-2026-0001'], 'ubl');
        } catch (RuntimeException $e) {
            assertTrue(str_contains($e->getMessage(), 'did not return XML'), 'Corrupt XML conversion should be rejected.');

            return;
        }

        throw new RuntimeException('Expected corrupt conversion response to be rejected.');
    },

    'rejects unsupported conversion targets before sending a request' => function (): void {
        $history = [];
        $client = superPdpClientWithHistory([], $history);

        try {
            $client->convertInvoiceJson(['number' => 'INV-2026-0001'], 'en16931');
        } catch (RuntimeException $e) {
            assertSameValue(0, count($history), 'Unsupported targets should not send HTTP requests.');

            return;
        }

        throw new RuntimeException('Expected unsupported conversion target to be rejected.');
    },

    'surfaces SUPER PDP HTTP errors during conversion' => function (): void {
        $history = [];
        $client = superPdpClientWithHistory([
            new Response(400, ['Content-Type' => 'application/json'], '{"error":"invalid invoice"}'),
        ], $history);

        try {
            $client->convertInvoiceJson(['number' => 'INV-2026-0001'], 'cii');
        } catch (SuperPdpHttpException $e) {
            assertSameValue(400, $e->status, 'Conversion HTTP error status should be preserved.');
            assertTrue(str_contains($e->responseBody, 'invalid invoice'), 'Conversion HTTP error body should be preserved.');

            return;
        }

        throw new RuntimeException('Expected conversion HTTP error to be raised.');
    },

    'accepts an upload handler that already closed the multipart stream' => function (): void {
        $path = tempnam(sys_get_temp_dir(), 'superpdp-validation-');

        if ($path === false) {
            throw new RuntimeException('Could not create validation test file.');
        }

        file_put_contents($path, '%PDF-1.7 synthetic');

        try {
            $handler = function (RequestInterface $request): FulfilledPromise {
                $request->getBody()->close();

                return new FulfilledPromise(new Response(
                    200,
                    ['Content-Type' => 'application/json'],
                    '{"valid":true}',
                ));
            };
            $http = new GuzzleClient([
                'base_uri' => 'https://api.superpdp.test',
                'handler' => $handler,
                'http_errors' => false,
            ]);
            $client = new SuperPdpClient([
                'base_url' => 'https://api.superpdp.test',
                'access_token' => 'test-token',
            ], $http);

            $report = $client->validateInvoiceFile($path);

            assertSameValue(true, $report['valid'] ?? null, 'Validation should survive handler-owned stream cleanup.');
        } finally {
            unlink($path);
        }
    },
];
