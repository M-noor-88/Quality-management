<?php

declare(strict_types=1);

namespace App\Modules\Evidence\Exceptions;

use RuntimeException;
use Throwable;

/**
 * A call to the remote File Service failed (non-2xx, unreachable, or an integrity violation). The
 * download controller maps this to a 502; the upload path surfaces a clean error. Messages carry
 * only method/path/status — never the response body, secrets, or file bytes (they get logged /
 * reported).
 */
final class FileServiceException extends RuntimeException
{
    public static function fromResponse(string $method, string $path, int $status): self
    {
        return new self("File service returned {$status} for {$method} {$path}.");
    }

    public static function unreachable(string $method, string $path, ?Throwable $previous = null): self
    {
        return new self("File service unreachable for {$method} {$path}.", 0, $previous);
    }

    public static function checksumMismatch(string $path): self
    {
        return new self("File service checksum mismatch for POST {$path}.");
    }

    public static function invalidKey(): self
    {
        return new self('File service returned a malformed object key.');
    }
}
