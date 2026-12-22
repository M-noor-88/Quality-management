<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Storage;

use App\Modules\Evidence\Exceptions\EvidenceNotFound;
use App\Modules\Evidence\Exceptions\FileServiceException;
use GuzzleHttp\Psr7\StreamWrapper;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * The HTTP transport to the File Service. Signs every request (FileServiceSigner), streams bytes
 * both ways (never buffering a whole file in memory), and maps failures to typed exceptions. The
 * object key is opaque and slash-free, so the signed path == the sent path.
 *
 * Retry policy: uploads (POST) are NEVER retried (not idempotent — a retry after a lost ACK would
 * orphan a second object). GET/DELETE are idempotent and may retry, re-signing each attempt.
 */
final class FileServiceClient
{
    private const KEY_PATTERN = '/^[A-Za-z0-9._-]{1,200}$/';

    public function __construct(private readonly FileServiceSigner $signer) {}

    public function upload(UploadedFile $file, string $tenantKey): StoredObject
    {
        $path = '/api/v1/files';

        $contentSha256 = hash_file('sha256', (string) $file->getRealPath());
        if ($contentSha256 === false) {
            throw FileServiceException::unreachable('POST', $path);
        }

        $handle = fopen((string) $file->getRealPath(), 'rb');
        if ($handle === false) {
            throw FileServiceException::unreachable('POST', $path);
        }

        try {
            $response = $this->base($this->uploadTimeout())
                ->withHeaders($this->signer->headers('POST', $path, $tenantKey, $contentSha256))
                ->attach('file', $handle, $file->getClientOriginalName())
                ->post($path);
        } catch (ConnectionException $e) {
            throw FileServiceException::unreachable('POST', $path, $e);
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }

        if ($response->status() !== 201) {
            throw FileServiceException::fromResponse('POST', $path, $response->status());
        }

        return $this->toStoredObject($response, $contentSha256, $path);
    }

    /**
     * @return resource
     */
    public function download(string $key, string $tenantKey)
    {
        $path = '/api/v1/files/'.$key;
        $response = $this->sendWithRetry('GET', $path, $tenantKey);

        if ($response->status() === 404) {
            throw EvidenceNotFound::forKey($key);
        }

        if ($response->status() !== 200) {
            throw FileServiceException::fromResponse('GET', $path, $response->status());
        }

        return StreamWrapper::getResource($response->toPsrResponse()->getBody());
    }

    public function delete(string $key, string $tenantKey): void
    {
        $path = '/api/v1/files/'.$key;
        $response = $this->sendWithRetry('DELETE', $path, $tenantKey);

        // 204 = deleted, 404 = already gone — both are success (idempotent).
        if ($response->status() === 204 || $response->status() === 404) {
            return;
        }

        throw FileServiceException::fromResponse('DELETE', $path, $response->status());
    }

    /**
     * Send an idempotent (GET/DELETE) request, retrying connection errors / 5xx / 429 with a fresh
     * signature each attempt. Returns the last response for the caller to interpret.
     */
    private function sendWithRetry(string $method, string $path, string $tenantKey): Response
    {
        $maxAttempts = max(1, (int) config('filestore.retry', 2) + 1);
        $lastConnectionError = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $response = $this->base($this->timeout())
                    ->withOptions(['stream' => $method === 'GET'])
                    ->withHeaders($this->signer->headers($method, $path, $tenantKey, null))
                    ->send($method, $path);
            } catch (ConnectionException $e) {
                $lastConnectionError = $e;

                continue;
            }

            if ($attempt < $maxAttempts && $this->isRetryable($response->status())) {
                continue;
            }

            return $response;
        }

        throw FileServiceException::unreachable($method, $path, $lastConnectionError);
    }

    private function isRetryable(int $status): bool
    {
        return $status >= 500 || $status === 429;
    }

    private function toStoredObject(Response $response, string $sentSha256, string $path): StoredObject
    {
        $body = $response->json();

        if (! is_array($body) || ! isset($body['key'], $body['size'])) {
            throw FileServiceException::fromResponse('POST', $path, $response->status());
        }

        $key = (string) $body['key'];
        if (preg_match(self::KEY_PATTERN, $key) !== 1) {
            throw FileServiceException::invalidKey();
        }

        $checksum = isset($body['checksum']) ? (string) $body['checksum'] : null;
        if ($checksum !== null && ! hash_equals($sentSha256, $checksum)) {
            throw FileServiceException::checksumMismatch($path);
        }

        $mime = isset($body['mime']) ? (string) $body['mime'] : 'application/octet-stream';

        return new StoredObject($key, (int) $body['size'], $mime, $checksum);
    }

    private function base(int $timeout): PendingRequest
    {
        return Http::baseUrl((string) config('filestore.base_url'))
            ->withOptions(['verify' => (bool) config('filestore.tls_verify', true)])
            ->connectTimeout((int) config('filestore.connect_timeout', 5))
            ->timeout($timeout);
    }

    private function timeout(): int
    {
        return (int) config('filestore.timeout', 15);
    }

    private function uploadTimeout(): int
    {
        return (int) config('filestore.upload_timeout', 60);
    }
}
