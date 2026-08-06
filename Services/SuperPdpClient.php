<?php

namespace Modules\SuperPdp\Services;

use GuzzleHttp\Client;
use Modules\SuperPdp\Data\SuperPdpFile;
use Modules\SuperPdp\Exceptions\SuperPdpHttpException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

class SuperPdpClient
{
    private const GENERATED_FORMATS = [
        'cii' => ['content_type' => 'application/xml', 'extension' => 'xml'],
        'ubl' => ['content_type' => 'application/xml', 'extension' => 'xml'],
        'ubl-peppol-bis' => ['content_type' => 'application/xml', 'extension' => 'xml'],
        'factur-x' => ['content_type' => 'application/pdf', 'extension' => 'pdf'],
    ];

    private const CONVERTED_FORMATS = [
        'cii' => ['content_type' => 'application/xml', 'extension' => 'xml'],
        'ubl' => ['content_type' => 'application/xml', 'extension' => 'xml'],
    ];

    private Client $http;

    private ?string $accessToken = null;

    public function __construct(private readonly array $config, ?Client $http = null)
    {
        $this->http = $http ?? new Client([
            'base_uri' => rtrim($config['base_url'] ?? 'https://api.superpdp.tech', '/'),
            'timeout' => 60,
            'http_errors' => false,
        ]);

        $this->accessToken = $config['access_token'] ?? null;
    }

    public function getCurrentSession(): array
    {
        return $this->requestJson('GET', '/v1.beta/oauth2_sessions/me');
    }

    public function getCurrentCompany(): array
    {
        return $this->requestJson('GET', '/v1.beta/companies/me');
    }

    public function listInvoiceEvents(int $invoiceId, ?int $startingAfterId = null): array
    {
        $query = ['invoice_id' => $invoiceId];

        if ($startingAfterId) {
            $query['starting_after_id'] = $startingAfterId;
        }

        return $this->requestJson('GET', '/v1.beta/invoice_events', ['query' => $query]);
    }

    public function listInvoices(
        ?string $direction = null,
        ?int $startingAfterId = null,
        int $limit = 100,
        string $order = 'asc',
    ): array {
        $query = [
            'limit' => min(max($limit, 1), 1000),
            'order' => $order,
        ];

        if ($direction) {
            $query['direction'] = $direction;
        }

        if ($startingAfterId) {
            $query['starting_after_id'] = $startingAfterId;
        }

        return $this->requestJson('GET', '/v1.beta/invoices', ['query' => $query]);
    }

    public function listFrenchDirectoryEntries(string $siren): array
    {
        if (! preg_match('/^\d{9}$/', $siren)) {
            throw new RuntimeException('French directory lookup requires a nine-digit SIREN.');
        }

        return $this->requestJson('GET', '/v1.beta/french_directory/entries', [
            'query' => ['number' => $siren],
        ], authenticated: false);
    }

    public function generateTestInvoice(string $format = 'factur-x', bool $b2c = false): SuperPdpFile
    {
        if (! isset(self::GENERATED_FORMATS[$format])) {
            throw new RuntimeException('Unsupported generated invoice format: '.$format);
        }

        return $this->requestFile('GET', '/v1.beta/invoices/generate_test_invoice', [
            'query' => [
                'format' => $format,
                'b2c' => $b2c ? 'true' : 'false',
            ],
            'headers' => [
                'Accept' => self::GENERATED_FORMATS[$format]['content_type'],
            ],
        ], self::GENERATED_FORMATS[$format]['extension']);
    }

    public function convertInvoiceJson(array $invoice, string $to): SuperPdpFile
    {
        if (! isset(self::CONVERTED_FORMATS[$to])) {
            throw new RuntimeException('Unsupported EN16931 JSON conversion target: '.$to);
        }

        $file = $this->requestFile('POST', '/v1.beta/invoices/convert', [
            'query' => [
                'from' => 'en16931',
                'to' => $to,
            ],
            'headers' => [
                'Accept' => self::CONVERTED_FORMATS[$to]['content_type'],
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($invoice, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        ], self::CONVERTED_FORMATS[$to]['extension'], authenticated: false);

        $this->assertConvertedInvoiceContents($file, $to);

        return $file;
    }

    public function convertInvoiceJsonWithPdf(array $invoice, string $pdfPath): SuperPdpFile
    {
        $handle = $this->openFile($pdfPath);

        try {
            $file = $this->requestFile('POST', '/v1.beta/invoices/convert', [
                'query' => [
                    'from' => 'en16931',
                    'to' => 'factur-x',
                ],
                'headers' => ['Accept' => 'application/pdf'],
                'multipart' => [
                    [
                        'name' => 'pdf',
                        'contents' => $handle,
                        'filename' => basename($pdfPath),
                        'headers' => ['Content-Type' => 'application/pdf'],
                    ],
                    [
                        'name' => 'invoice',
                        'contents' => json_encode($invoice, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                        'filename' => 'invoice.json',
                        'headers' => ['Content-Type' => 'application/json'],
                    ],
                ],
            ], 'pdf', authenticated: false);

            $this->assertConvertedInvoiceContents($file, 'factur-x');

            return $file;
        } finally {
            $this->closeFile($handle);
        }
    }

    public function createInvoiceFromFile(
        string $path,
        string $mimeType,
        string $externalId,
        ?string $processingRule = null,
        bool $disablePreCheck = false,
    ): array {
        if (strlen($externalId) > 36) {
            throw new RuntimeException('SUPER PDP external_id must be 36 characters or fewer.');
        }

        $query = ['external_id' => $externalId];

        if ($processingRule) {
            $query['processing_rule'] = $processingRule;
        }

        if ($disablePreCheck) {
            $query['disable_pre_check'] = 'true';
        }

        $handle = $this->openFile($path);

        try {
            return $this->requestJson('POST', '/v1.beta/invoices', [
                'query' => $query,
                'headers' => ['Content-Type' => $mimeType],
                'body' => $handle,
            ]);
        } finally {
            $this->closeFile($handle);
        }
    }

    public function validateInvoiceFile(string $path): array
    {
        $handle = $this->openFile($path);

        try {
            return $this->requestJson('POST', '/v1.beta/validation_reports', [
                'multipart' => [[
                    'name' => 'file',
                    'contents' => $handle,
                    'filename' => basename($path),
                ]],
            ]);
        } finally {
            $this->closeFile($handle);
        }
    }

    public function getInvoice(int $invoiceId, string $format = 'en16931'): array
    {
        return $this->requestJson('GET', '/v1.beta/invoices/'.$invoiceId, [
            'query' => ['format' => $format],
        ]);
    }

    public function getInvoiceFile(int $invoiceId, string $format): SuperPdpFile
    {
        $extension = match ($format) {
            'factur-x' => 'pdf',
            'cii', 'ubl' => 'xml',
            'original' => null,
            default => throw new RuntimeException('Unsupported invoice file format: '.$format),
        };

        return $this->requestFile('GET', '/v1.beta/invoices/'.$invoiceId, [
            'query' => ['format' => $format],
        ], $extension);
    }

    public function token(): string
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        if (empty($this->config['client_id']) || empty($this->config['client_secret'])) {
            throw new RuntimeException('SUPER PDP credentials are not configured.');
        }

        $response = $this->http->post('/oauth2/token', [
            'auth' => [$this->config['client_id'], $this->config['client_secret']],
            'form_params' => ['grant_type' => 'client_credentials'],
            'headers' => ['Accept' => 'application/json'],
        ]);

        $data = $this->decodeResponse($response->getStatusCode(), (string) $response->getBody());

        if (empty($data['access_token'])) {
            throw new RuntimeException('SUPER PDP token response did not include access_token.');
        }

        return $this->accessToken = $data['access_token'];
    }

    public function requestJson(string $method, string $uri, array $options = [], bool $authenticated = true): array
    {
        $options['headers']['Accept'] = $options['headers']['Accept'] ?? 'application/json';

        if ($authenticated) {
            $options['headers']['Authorization'] = 'Bearer '.$this->token();
        }

        $response = $this->http->request($method, $uri, $options);

        return $this->decodeJsonResponse($response);
    }

    private function requestFile(
        string $method,
        string $uri,
        array $options,
        ?string $extension,
        bool $authenticated = true,
    ): SuperPdpFile {
        if ($authenticated) {
            $options['headers']['Authorization'] = 'Bearer '.$this->token();
        }

        $response = $this->http->request($method, $uri, $options);
        $body = (string) $response->getBody();
        $status = $response->getStatusCode();
        $contentType = $response->getHeaderLine('Content-Type');

        if ($status < 200 || $status >= 300) {
            throw new SuperPdpHttpException($status, $body);
        }

        return new SuperPdpFile(
            contents: $body,
            contentType: $contentType,
            extension: $extension ?: $this->extensionFromContentType($contentType),
        );
    }

    private function decodeResponse(int $status, string $body): array
    {
        $data = $body === '' ? [] : json_decode($body, true);

        if ($status < 200 || $status >= 300) {
            throw new SuperPdpHttpException($status, $body);
        }

        if ($body !== '' && ! is_array($data)) {
            throw new RuntimeException('SUPER PDP returned non-JSON response: '.$body);
        }

        return $data ?? [];
    }

    private function decodeJsonResponse(ResponseInterface $response): array
    {
        return $this->decodeResponse($response->getStatusCode(), (string) $response->getBody());
    }

    /**
     * @return resource
     */
    private function openFile(string $path)
    {
        $handle = @fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('Could not open invoice file: '.$path);
        }

        return $handle;
    }

    /**
     * Guzzle may close an uploaded stream after consuming a multipart body.
     * Closing an already-closed resource is a TypeError on current PHP versions.
     *
     * @param  resource  $handle
     */
    private function closeFile($handle): void
    {
        if (is_resource($handle)) {
            fclose($handle);
        }
    }

    private function extensionFromContentType(string $contentType): string
    {
        $mediaType = strtolower(trim(explode(';', $contentType, 2)[0] ?? ''));

        return match ($mediaType) {
            'application/pdf' => 'pdf',
            'application/json' => 'json',
            'application/xml', 'text/xml' => 'xml',
            default => 'bin',
        };
    }

    private function assertConvertedInvoiceContents(SuperPdpFile $file, string $format): void
    {
        $contents = $this->withoutUtf8Bom($file->contents);

        if (in_array($format, ['cii', 'ubl'], true) && ! str_starts_with(ltrim($contents), '<')) {
            throw new RuntimeException('SUPER PDP conversion to '.$format.' did not return XML content.');
        }

        if ($format === 'factur-x' && ! str_starts_with($contents, '%PDF')) {
            throw new RuntimeException('SUPER PDP conversion to Factur-X did not return PDF content.');
        }
    }

    private function withoutUtf8Bom(string $contents): string
    {
        return str_starts_with($contents, "\xEF\xBB\xBF") ? substr($contents, 3) : $contents;
    }
}
