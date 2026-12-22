<?php

declare(strict_types=1);

use App\Modules\Evidence\Storage\FileServiceSigner;
use Illuminate\Support\Carbon;

/*
| Locks the File Service wire format (the canonical string-to-sign + HMAC). If the join character,
| field order, method casing, or empty-body hash ever change, these fail.
*/

it('signs the canonical string with the empty-body hash for bodyless requests', function () {
    config(['filestore.hmac_secret' => 'test-secret-value']);

    $signature = (new FileServiceSigner)->sign('get', '/api/v1/files/obj_1', '1700000000', 'abc123', null);

    $expected = hash_hmac(
        'sha256',
        "GET\n/api/v1/files/obj_1\n1700000000\nabc123\n".FileServiceSigner::EMPTY_BODY_SHA256,
        'test-secret-value',
    );
    expect($signature)->toBe($expected);
});

it('signs the content hash for uploads and uppercases the method', function () {
    config(['filestore.hmac_secret' => 'test-secret-value']);

    $signature = (new FileServiceSigner)->sign('post', '/api/v1/files', '1700000000', 'abc123', 'deadbeef');

    $expected = hash_hmac('sha256', "POST\n/api/v1/files\n1700000000\nabc123\ndeadbeef", 'test-secret-value');
    expect($signature)->toBe($expected);
});

it('emits signed headers with a fresh timestamp + nonce and never leaks the secret', function () {
    config(['filestore.hmac_secret' => 'test-secret-value', 'filestore.api_key' => 'test-api-key']);
    Carbon::setTestNow(Carbon::createFromTimestamp(1700000000));

    $signer = new FileServiceSigner;
    $headers = $signer->headers('POST', '/api/v1/files', 'tenant-uuid', 'contenthash');

    expect($headers['X-Kama-Timestamp'])->toBe('1700000000')
        ->and($headers['X-Kama-Nonce'])->toMatch('/^[0-9a-f]{32}$/')
        ->and($headers['X-Kama-Tenant'])->toBe('tenant-uuid')
        ->and($headers['Authorization'])->toBe('Bearer test-api-key')
        ->and($headers['X-Kama-Content-SHA256'])->toBe('contenthash')
        ->and($headers['X-Kama-Signature'])->toBe(
            $signer->sign('POST', '/api/v1/files', '1700000000', $headers['X-Kama-Nonce'], 'contenthash'),
        );

    // The HMAC secret must never appear in any emitted header value.
    foreach ($headers as $value) {
        expect($value)->not->toContain('test-secret-value');
    }

    Carbon::setTestNow();
});

it('omits the content-hash header for bodyless requests', function () {
    config(['filestore.hmac_secret' => 's', 'filestore.api_key' => 'k']);

    $headers = (new FileServiceSigner)->headers('GET', '/api/v1/files/x', 'tenant', null);

    expect($headers)->not->toHaveKey('X-Kama-Content-SHA256');
});
