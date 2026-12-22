<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Exceptions;

use RuntimeException;

/**
 * A widget source was malformed (R-8 — a named exception, never a generic one): a widget had no
 * sources, or a source bound zero/two inputs instead of exactly one (R-3). The FormRequest is the
 * primary guard; the Actions assert this defensively so the rule holds for any caller.
 */
final class InvalidWidgetSource extends RuntimeException
{
    public static function none(): self
    {
        return new self('A widget needs at least one source — a field or a calculated field.');
    }

    public static function notExactlyOne(): self
    {
        return new self('Each widget source must be exactly one input — a field or a calculated field.');
    }
}
