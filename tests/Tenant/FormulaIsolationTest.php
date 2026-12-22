<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Role;
use App\Modules\Forms\Actions\CreateFieldAction;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Enums\RecordStatus;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\FieldValue;
use App\Modules\Formula\Actions\CreateCalculatedFieldAction;
use App\Modules\Formula\Models\CalculatedField;
use App\Modules\Formula\Services\FormulaEvaluator;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;

/*
| AC-5 — calculated fields and their evaluation are confined to a tenant's schema. Two tenants
| build the same formula (same technical_name) over different data; each evaluates against only
| its own field_values and neither sees the other's.
*/

// Build a full closure-rate slice in the current tenant and evaluate it; returns the result.
function fiBuildAndEvaluate(int $userId, int $closedValue, int $totalValue): ?float
{
    $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])->id;
    $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id;
    $process = app(CreateProcessAction::class)->execute([
        'management_system_id' => $ms, 'department_id' => $dept, 'name' => 'Audits', 'code' => 'PRC-1',
    ])->id;
    $activity = app(CreateActivityAction::class)->execute(['process_id' => $process, 'name' => 'Audit log', 'code' => 'ACT-1']);
    $closed = app(CreateFieldAction::class)->execute($activity->id, ['name' => 'Closed', 'type' => FieldType::Number]);
    $total = app(CreateFieldAction::class)->execute($activity->id, ['name' => 'Total', 'type' => FieldType::Number]);
    $calc = app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'Closure Rate', 'expression' => '(closed/total)*100']);

    $record = ActivityRecord::create([
        'activity_id' => $activity->id, 'period_date' => '2026-01-01',
        'status' => RecordStatus::Submitted, 'created_by' => $userId,
    ]);
    FieldValue::create(['activity_record_id' => $record->id, 'field_id' => $closed->id, 'value' => ['v' => $closedValue], 'numeric_value' => $closedValue]);
    FieldValue::create(['activity_record_id' => $record->id, 'field_id' => $total->id, 'value' => ['v' => $totalValue], 'numeric_value' => $totalValue]);

    return app(FormulaEvaluator::class)->evaluateForPeriod($calc, '2026-01-01');
}

it('isolates calculated fields and their evaluation between tenants', function () {
    $acmeUserId = $this->makeUser('admin', email: 'admin@acme.test')->id;
    $acmeResult = $this->tenant->run(fn () => fiBuildAndEvaluate($acmeUserId, 7, 10));

    // A second tenant cannot see acme's calculated field.
    $other = $this->provision('Other Co', 'other');
    expect($other->run(fn () => CalculatedField::query()->count()))->toBe(0);

    $otherUserId = $other->run(fn () => app(CreateUserAction::class)->execute(
        'Other Admin', 'admin@other.test', 'password',
        (int) Role::query()->where('slug', 'admin')->value('id'), [],
    )->id);
    $otherResult = $other->run(fn () => fiBuildAndEvaluate($otherUserId, 3, 10));

    // Same formula, same technical_name, different data → schema-scoped results.
    expect($acmeResult)->toBe(70.0);
    expect($otherResult)->toBe(30.0);

    // Each schema holds exactly its own single calculated field.
    expect($this->tenant->run(fn () => CalculatedField::query()->count()))->toBe(1);
    expect($other->run(fn () => CalculatedField::query()->count()))->toBe(1);
});
