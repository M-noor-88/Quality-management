<?php

declare(strict_types=1);

namespace App\Modules\Formula\Actions;

use App\Modules\Formula\Models\CalculatedField;
use App\Modules\Formula\Services\FormulaService;
use App\Modules\Structure\Models\Activity;

/**
 * Creates a calculated field on an activity (Wizard Step 5a). Delegates the parse → extract →
 * cycle-check → persist coordination to FormulaService; throws the engine exceptions for the
 * controller to surface. Audited via LogsActivity on the model.
 */
final class CreateCalculatedFieldAction
{
    public function __construct(private readonly FormulaService $service) {}

    /**
     * @param  array{name: string, expression: string, output_type?: string, technical_name?: string|null}  $input
     */
    public function execute(Activity $activity, array $input): CalculatedField
    {
        return $this->service->create($activity, $input);
    }
}
