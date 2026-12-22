<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Storage;

/**
 * The result of storing an evidence file, independent of the backend (local disk or file
 * service). `key` is what gets persisted to evidence_files.storage_path; `checksum` is the
 * SHA-256 of the bytes (used to verify integrity end-to-end in the remote path).
 */
final class StoredObject
{
    public function __construct(
        public readonly string $key,
        public readonly int $size,
        public readonly string $mime,
        public readonly ?string $checksum = null,
    ) {}
}
