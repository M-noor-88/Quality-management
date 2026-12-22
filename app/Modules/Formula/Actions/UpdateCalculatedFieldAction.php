<?php

declare(strict_types=1);

namespace App\Modules\Formula\Actions;

use App\Modules\Formula\Models\CalculatedField;
use App\Modules\Formula\Services\FormulaService;

/**
 * Updates a calculated field's name / expression / output type (its `technical_name` is fixed).
 * Re-parses, re-extracts dependencies (excluding itself), re-checks for cycles, and replaces the
 * dependency rows — all via FormulaService. Audited via LogsActivity.
 */
final class UpdateCalculatedFieldAction
{
    public function __construct(private readonly FormulaService $service) {}

    /**
     * @param  array{name: string, expression: string, output_type?: string}  $input
     */
    public function execute(CalculatedField $calc, array $input): CalculatedField
    {
        return $this->service->update($calc, $input);
    }
}
