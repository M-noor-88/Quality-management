<?php

declare(strict_types=1);

namespace App\Modules\SetupWizard\Support;

use App\Modules\SetupWizard\Enums\WarningCode;

/**
 * One advisory validation result for the Review step. Carries the typed code (for the UI/tests),
 * a human message, and the optional scope it points at (e.g. the activity name). Warnings are
 * informational only — they are never a gate on activation (R9/D5).
 */
final class Warning
{
    public function __construct(
        public readonly WarningCode $code,
        public readonly string $message,
        public readonly ?string $scope = null,
    ) {}

    /**
     * @return array{code: string, message: string, scope: string|null}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code->value,
            'message' => $this->message,
            'scope' => $this->scope,
        ];
    }
}
