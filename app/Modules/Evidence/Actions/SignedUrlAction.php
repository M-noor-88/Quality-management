<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Actions;

use App\Modules\Evidence\Models\EvidenceFile;
use Illuminate\Support\Facades\URL;

/**
 * Mints a temporary signed URL to stream an evidence file — the only way evidence is ever
 * served (same guarantee as an S3 presigned URL, but on the local disk). The signature is
 * bound to the full URL incl. the tenant subdomain host and expires after a short TTL, so it
 * cannot be reused on another tenant or shared indefinitely.
 */
final class SignedUrlAction
{
    public function execute(EvidenceFile $evidence): string
    {
        return URL::temporarySignedRoute(
            'tenant.evidence.download',
            now()->addMinutes((int) config('evidence.signed_url_ttl', 15)),
            ['evidence' => $evidence->id],
        );
    }
}
