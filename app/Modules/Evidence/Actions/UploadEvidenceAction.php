<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Actions;

use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Evidence\Storage\EvidenceStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Stores an uploaded file via the active EvidenceStorage backend (local disk or File Service) and
 * records its metadata. The `storage_path` column holds whatever key the backend returns. The new
 * row is an orphan (no owner) — it is linked to a field value when the activity record that
 * references it is saved. MIME/size are validated upstream by the UploadEvidenceRequest.
 */
final class UploadEvidenceAction
{
    public function __construct(private readonly EvidenceStorage $storage) {}

    public function execute(UploadedFile $file, int $uploadedBy): EvidenceFile
    {
        $tenantKey = (string) (tenant()?->getTenantKey() ?? 'shared');
        $stored = $this->storage->put($file, $tenantKey);

        try {
            return EvidenceFile::query()->create([
                'storage_path' => $stored->key,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'mime_type' => $stored->mime,
                'size_bytes' => $stored->size,
                'uploaded_by' => $uploadedBy,
            ]);
        } catch (Throwable $e) {
            // The bytes were stored but the row was not — remove the now-orphaned object so a
            // failed upload leaves nothing behind. A cleanup failure must not mask the original.
            $this->rollback($stored->key);

            throw $e;
        }
    }

    private function rollback(string $key): void
    {
        try {
            $this->storage->delete($key);
        } catch (Throwable $cleanupError) {
            Log::warning('filestore.orphan', [
                'key' => $key,
                'reason' => $cleanupError->getMessage(),
            ]);
        }
    }
}
