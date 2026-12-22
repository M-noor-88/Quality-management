<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Support;

use App\Modules\Evidence\Actions\SignedUrlAction;
use App\Modules\Evidence\Models\EvidenceFile;

/**
 * Serializes an evidence file into the camelCased shape the upload control + history table
 * consume. `downloadUrl` is a freshly-minted temporary signed route — never a permanent path.
 */
final class EvidenceData
{
    /**
     * @return array<string, mixed>
     */
    public static function one(EvidenceFile $evidence): array
    {
        return [
            'id' => $evidence->id,
            'originalName' => $evidence->original_name,
            'mimeType' => $evidence->mime_type,
            'sizeBytes' => $evidence->size_bytes,
            'isImage' => $evidence->isImage(),
            'downloadUrl' => app(SignedUrlAction::class)->execute($evidence),
        ];
    }
}
