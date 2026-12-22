<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Exceptions;

use RuntimeException;

/**
 * The requested evidence object does not exist in the active storage backend. The download
 * controller maps this to a 404. The message is intentionally generic (the key is never echoed).
 */
final class EvidenceNotFound extends RuntimeException
{
    public static function forKey(string $key): self
    {
        return new self('Evidence object not found.');
    }
}
