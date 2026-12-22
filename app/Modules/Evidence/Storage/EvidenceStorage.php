<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Storage;

use App\Modules\Evidence\Exceptions\EvidenceNotFound;
use App\Modules\Evidence\Exceptions\FileServiceException;
use Illuminate\Http\UploadedFile;

/**
 * Storage seam for evidence bytes. The two byte sites (UploadEvidenceAction,
 * EvidenceController::download) depend on this contract, never on a concrete disk or HTTP client,
 * so the backend is swappable via config('evidence.driver'). The `storage_path` column holds
 * whatever `put()` returns as the key.
 */
interface EvidenceStorage
{
    /**
     * Persist an uploaded file for a tenant and return its stored key + metadata.
     */
    public function put(UploadedFile $file, string $tenantKey): StoredObject;

    /**
     * Open a readable byte stream for a stored key.
     *
     * @return resource
     *
     * @throws EvidenceNotFound when the object does not exist (→ 404)
     * @throws FileServiceException on a service/transport failure (→ 502)
     */
    public function stream(string $key);

    /**
     * Whether an object exists for the given key.
     */
    public function exists(string $key): bool;

    /**
     * Delete a stored object. Idempotent — a missing object is not an error.
     */
    public function delete(string $key): void;
}
