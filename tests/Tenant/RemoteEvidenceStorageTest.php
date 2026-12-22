<?php

declare(strict_types=1);

use App\Modules\Evidence\Exceptions\FileServiceException;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Evidence\Storage\EvidenceStorage;
use App\Modules\Evidence\Storage\LocalEvidenceStorage;
use App\Modules\Evidence\Storage\RemoteEvidenceStorage;
use App\Modules\Evidence\Storage\StoredObject;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/*
| Remote evidence driver (proxy model): QMS forwards uploads to the File Service and re-streams
| downloads through its own signed route. The service is faked with Http::fake — the frontend
| contract is unchanged. Default driver stays `local` (phpunit.xml), so this opts in per test.
*/

function useRemoteFileService(): void
{
    config([
        'evidence.driver' => 'remote',
        'filestore.base_url' => 'https://files.test',
        'filestore.api_key' => 'test-key',
        'filestore.hmac_secret' => 'test-secret',
        'filestore.retry' => 1,
        'filestore.tls_verify' => true,
    ]);

    app()->forgetInstance(EvidenceStorage::class);
}

it('binds the local driver by default and the remote driver when configured', function () {
    config(['evidence.driver' => 'local']);
    app()->forgetInstance(EvidenceStorage::class);
    expect(app(EvidenceStorage::class))->toBeInstanceOf(LocalEvidenceStorage::class);

    useRemoteFileService();
    expect(app(EvidenceStorage::class))->toBeInstanceOf(RemoteEvidenceStorage::class);
});

it('uploads to the file service with signed headers and returns the stored object', function () {
    useRemoteFileService();
    $file = UploadedFile::fake()->create('report.pdf', 4, 'application/pdf');
    $sha = hash_file('sha256', $file->getRealPath());

    Http::fake(['files.test/api/v1/files' => Http::response([
        'key' => 'obj_abc123',
        'size' => $file->getSize(),
        'mime' => 'application/pdf',
        'checksum' => $sha,
    ], 201)]);

    $stored = app(EvidenceStorage::class)->put($file, 'tenant-key-123');

    expect($stored)->toBeInstanceOf(StoredObject::class)
        ->and($stored->key)->toBe('obj_abc123')
        ->and($stored->mime)->toBe('application/pdf')
        ->and($stored->size)->toBe($file->getSize());

    Http::assertSent(fn ($request) => $request->url() === 'https://files.test/api/v1/files'
        && $request->method() === 'POST'
        && $request->hasHeader('Authorization', 'Bearer test-key')
        && $request->hasHeader('X-Kama-Tenant', 'tenant-key-123')
        && $request->hasHeader('X-Kama-Content-SHA256', $sha)
        && $request->hasHeader('X-Kama-Nonce')
        && $request->hasHeader('X-Kama-Timestamp')
        && $request->hasHeader('X-Kama-Signature'));
});

it('rejects an upload whose returned checksum does not match the bytes sent', function () {
    useRemoteFileService();
    $file = UploadedFile::fake()->create('report.pdf', 4, 'application/pdf');

    Http::fake(['files.test/api/v1/files' => Http::response([
        'key' => 'obj_x', 'size' => $file->getSize(), 'mime' => 'application/pdf', 'checksum' => 'not-the-real-hash',
    ], 201)]);

    expect(fn () => app(EvidenceStorage::class)->put($file, 'tk'))->toThrow(FileServiceException::class);
});

it('rejects a malformed object key returned by the service', function () {
    useRemoteFileService();
    $file = UploadedFile::fake()->create('report.pdf', 4, 'application/pdf');

    Http::fake(['files.test/api/v1/files' => Http::response([
        'key' => '../../etc/passwd', 'size' => $file->getSize(), 'mime' => 'application/pdf',
    ], 201)]);

    expect(fn () => app(EvidenceStorage::class)->put($file, 'tk'))->toThrow(FileServiceException::class);
});

it('throws on a failed upload and never retries POST', function () {
    useRemoteFileService();
    $file = UploadedFile::fake()->create('report.pdf', 4, 'application/pdf');

    Http::fake(['files.test/api/v1/files' => Http::response('', 500)]);

    expect(fn () => app(EvidenceStorage::class)->put($file, 'tk'))->toThrow(FileServiceException::class);
    Http::assertSentCount(1);
});

it('proxies an upload then streams the file back through QMS, inline for images', function () {
    useRemoteFileService();
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $file = UploadedFile::fake()->create('photo.png', 4, 'image/png');
    $sha = hash_file('sha256', $file->getRealPath());

    Http::fake([
        'files.test/api/v1/files' => Http::response([
            'key' => 'obj_photo', 'size' => $file->getSize(), 'mime' => 'image/png', 'checksum' => $sha,
        ], 201),
        'files.test/api/v1/files/*' => Http::response('PNGBYTES', 200),
    ]);

    $upload = $this->actingAsTenant($admin)
        ->post('http://acme.localhost/evidence', ['file' => $file])
        ->assertCreated()
        ->json();

    // storage_path holds the opaque remote key, not a local path.
    $evidence = $this->tenant->run(fn () => EvidenceFile::query()->firstOrFail());
    expect($evidence->storage_path)->toBe('obj_photo');

    $response = $this->get($upload['downloadUrl']);
    $response->assertOk();
    expect($response->streamedContent())->toBe('PNGBYTES');
    expect($response->headers->get('content-disposition'))->toContain('inline');
});

it('returns 404 when the service has no such object', function () {
    useRemoteFileService();
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $file = UploadedFile::fake()->create('doc.pdf', 4, 'application/pdf');
    $sha = hash_file('sha256', $file->getRealPath());

    Http::fake([
        'files.test/api/v1/files' => Http::response([
            'key' => 'obj_doc', 'size' => $file->getSize(), 'mime' => 'application/pdf', 'checksum' => $sha,
        ], 201),
        'files.test/api/v1/files/*' => Http::response('', 404),
    ]);

    $downloadUrl = $this->actingAsTenant($admin)
        ->post('http://acme.localhost/evidence', ['file' => $file])
        ->assertCreated()
        ->json('downloadUrl');

    $this->get($downloadUrl)->assertNotFound();
});

it('returns 502 and leaks nothing when the service errors on download', function () {
    useRemoteFileService();
    // Assert production rendering: debug pages (Ignition) intentionally show developers the
    // outbound HTTP calls, but prod runs APP_DEBUG=false — a generic 502 with no service detail.
    config(['app.debug' => false]);
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $file = UploadedFile::fake()->create('doc.pdf', 4, 'application/pdf');
    $sha = hash_file('sha256', $file->getRealPath());

    Http::fake([
        'files.test/api/v1/files' => Http::response([
            'key' => 'obj_doc', 'size' => $file->getSize(), 'mime' => 'application/pdf', 'checksum' => $sha,
        ], 201),
        'files.test/api/v1/files/*' => Http::response('internal-secret-detail', 500),
    ]);

    $downloadUrl = $this->actingAsTenant($admin)
        ->post('http://acme.localhost/evidence', ['file' => $file])
        ->assertCreated()
        ->json('downloadUrl');

    $response = $this->get($downloadUrl);
    $response->assertStatus(502);
    expect($response->getContent())->not->toContain('internal-secret-detail');
});
