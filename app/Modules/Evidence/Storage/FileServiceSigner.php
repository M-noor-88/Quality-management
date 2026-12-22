<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Storage;

/**
 * Builds the signed headers every File Service request carries (Bearer key + timestamp + single-use
 * nonce + HMAC-SHA256 signature). The signature covers a canonical string-to-sign so the service
 * can verify integrity and reject replays. `sign()` is pure (deterministic given its inputs) so the
 * exact wire format is unit-testable; `headers()` generates a fresh timestamp + nonce per call.
 */
final class FileServiceSigner
{
    /** SHA-256 of the empty string — the body hash used for bodyless (GET/DELETE) requests. */
    public const EMPTY_BODY_SHA256 = 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855';

    /**
     * @return array<string, string>
     */
    public function headers(string $method, string $path, string $tenantKey, ?string $contentSha256 = null): array
    {
        $timestamp = (string) now()->getTimestamp();
        $nonce = bin2hex(random_bytes(16));

        $headers = [
            'Authorization' => 'Bearer '.(string) config('filestore.api_key'),
            'X-Kama-Timestamp' => $timestamp,
            'X-Kama-Nonce' => $nonce,
            'X-Kama-Tenant' => $tenantKey,
            'X-Kama-Signature' => $this->sign($method, $path, $timestamp, $nonce, $contentSha256),
            'Accept' => 'application/json',
        ];

        if ($contentSha256 !== null) {
            $headers['X-Kama-Content-SHA256'] = $contentSha256;
        }

        return $headers;
    }

    /**
     * The HMAC-SHA256 of the canonical string-to-sign:
     * "{METHOD}\n{path}\n{timestamp}\n{nonce}\n{contentHash}" (LF-joined, no trailing newline).
     * A bodyless request uses the empty-string hash. Returns lowercase hex.
     */
    public function sign(string $method, string $path, string $timestamp, string $nonce, ?string $contentSha256): string
    {
        $stringToSign = implode("\n", [
            strtoupper($method),
            $path,
            $timestamp,
            $nonce,
            $contentSha256 ?? self::EMPTY_BODY_SHA256,
        ]);

        return hash_hmac('sha256', $stringToSign, (string) config('filestore.hmac_secret'));
    }
}
