<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Storage;

use App\Modules\Evidence\Exceptions\EvidenceNotFound;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The default backend: bytes on the private `evidence` disk under a per-tenant prefix
 * (`tenants/{tenant}/evidence/{uuid}.{ext}`), byte-identical to the original scheme. The disk is
 * resolved lazily per call so Storage::fake('evidence') still intercepts it in tests, and the disk
 * throws on failure (config/filesystems.php `throw => true`).
 */
final class LocalEvidenceStorage implements EvidenceStorage
{
    public function put(UploadedFile $file, string $tenantKey): StoredObject
    {
        $directory = "tenants/{$tenantKey}/evidence";
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');
        $name = Str::uuid()->toString().($extension !== '' ? '.'.$extension : '');
        $key = $directory.'/'.$name;

        // Hash the temp file before it is stored (the source path is only valid pre-write).
        $checksum = hash_file('sha256', (string) $file->getRealPath());
        $size = (int) $file->getSize();
        $mime = $file->getClientMimeType() ?: 'application/octet-stream';

        Storage::disk($this->disk())->putFileAs($directory, $file, $name);

        return new StoredObject($key, $size, $mime, $checksum === false ? null : $checksum);
    }

    /**
     * @return resource
     */
    public function stream(string $key)
    {
        $disk = Storage::disk($this->disk());

        if (! $disk->exists($key)) {
            throw EvidenceNotFound::forKey($key);
        }

        $stream = $disk->readStream($key);

        if (! is_resource($stream)) {
            throw EvidenceNotFound::forKey($key);
        }

        return $stream;
    }

    public function exists(string $key): bool
    {
        return Storage::disk($this->disk())->exists($key);
    }

    public function delete(string $key): void
    {
        Storage::disk($this->disk())->delete($key);
    }

    private function disk(): string
    {
        return (string) config('evidence.disk', 'evidence');
    }
}
