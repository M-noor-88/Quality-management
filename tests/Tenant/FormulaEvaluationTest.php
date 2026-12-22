<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Forms\Actions\CreateFieldAction;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Enums\RecordStatus;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\FieldValue;
use App\Modules\Formula\Actions\CreateCalculatedFieldAction;
use App\Modules\Formula\Actions\DeleteCalculatedFieldAction;
use App\Modules\Formula\Exceptions\UnknownFormulaReference;
use App\Modules\Formula\Services\FormulaEvaluator;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;

/*
| FormulaEvaluator DB path: reads field_values.numeric_value for a period, sums across records
| (null-skipping), handles division-by-zero → null, and resolves nested calc references with
| memoization (Arch §7.6). Runs inside the tenant schema (isolation is structural).
*/

// Build an activity with `closed` + `total` numeric fields; returns [activity, closedId, totalId].
function feActivity(): array
{
    $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])->id;
    $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id;
    $process = app(CreateProcessAction::class)->execute([
        'management_system_id' => $ms, 'department_id' => $dept, 'name' => 'Audits', 'code' => 'PRC-1',
    ])->id;
    $activity = app(CreateActivityAction::class)->execute(['process_id' => $process, 'name' => 'Audit log', 'code' => 'ACT-1']);
    $closed = app(CreateFieldAction::class)->execute($activity->id, ['name' => 'Closed', 'type' => FieldType::Number]);
    $total = app(CreateFieldAction::class)->execute($activity->id, ['name' => 'Total', 'type' => FieldType::Number]);

    return [$activity, $closed->id, $total->id];
}

// Persist one record for a period with the given numeric values (null skips the field).
function feRecord(int $activityId, int $userId, string $period, array $values): void
{
    $record = ActivityRecord::create([
        'activity_id' => $activityId, 'period_date' => $period,
        'status' => RecordStatus::Submitted, 'created_by' => $userId,
    ]);

    foreach ($values as $fieldId => $value) {
        if ($value !== null) {
            FieldValue::create([
                'activity_record_id' => $record->id, 'field_id' => $fieldId,
                'value' => ['v' => $value], 'numeric_value' => $value,
            ]);
        }
    }
}

it('evaluates the closure-rate KPI for a single-record period', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $result = $this->tenant->run(function () use ($userId): ?float {
        [$activity, $closed, $total] = feActivity();
        $calc = app(CreateCalculatedFieldAction::class)->execute($activity, [
            'name' => 'Closure Rate', 'expression' => '(closed/total)*100', 'output_type' => 'percentage',
        ]);
        feRecord($activity->id, $userId, '2026-01-01', [$closed => 7, $total => 10]);

        return app(FormulaEvaluator::class)->evaluateForPeriod($calc, '2026-01-01');
    });

    expect($result)->toBe(70.0);
});

it('aggregates across the period, skipping nulls', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $results = $this->tenant->run(function () use ($userId): array {
        [$activity, $closed, $total] = feActivity();
        $sum = app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'Total Closed', 'expression' => 'SUM(closed)']);
        $count = app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'Count', 'expression' => 'COUNT(closed)']);
        $avg = app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'Average', 'expression' => 'AVG(closed)']);

        feRecord($activity->id, $userId, '2026-01-01', [$closed => 5, $total => 1]);
        feRecord($activity->id, $userId, '2026-01-01', [$closed => null, $total => 1]); // closed missing → skipped
        feRecord($activity->id, $userId, '2026-01-01', [$closed => 3, $total => 1]);

        $evaluator = app(FormulaEvaluator::class);

        return [
            'sum' => $evaluator->evaluateForPeriod($sum, '2026-01-01'),
            'count' => $evaluator->evaluateForPeriod($count, '2026-01-01'),
            'avg' => $evaluator->evaluateForPeriod($avg, '2026-01-01'),
        ];
    });

    expect($results['sum'])->toBe(8.0);
    expect($results['count'])->toBe(2.0); // the null record is skipped
    expect($results['avg'])->toBe(4.0);
});

it('returns null on division by zero in a period', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $result = $this->tenant->run(function () use ($userId): ?float {
        [$activity, $closed, $total] = feActivity();
        $calc = app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'Rate', 'expression' => '(closed/total)*100']);
        feRecord($activity->id, $userId, '2026-01-01', [$closed => 5, $total => 0]);

        return app(FormulaEvaluator::class)->evaluateForPeriod($calc, '2026-01-01');
    });

    expect($result)->toBeNull();
});

it('resolves a nested calculated field', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $result = $this->tenant->run(function () use ($userId): ?float {
        [$activity, $closed, $total] = feActivity();
        app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'Rate', 'expression' => '(closed/total)*100']);
        $double = app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'Double Rate', 'expression' => 'rate * 2']);
        feRecord($activity->id, $userId, '2026-01-01', [$closed => 7, $total => 10]);

        return app(FormulaEvaluator::class)->evaluateForPeriod($double, '2026-01-01');
    });

    expect($result)->toBe(140.0);
});

it('throws on a dangling calculated-field reference left by a delete', function () {
    $userId = $this->makeUser('admin', email: 'admin@acme.test')->id;

    $this->tenant->run(function () use ($userId): void {
        [$activity, $closed, $total] = feActivity();
        $a = app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'A', 'expression' => 'closed + 1']);
        $b = app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'B', 'expression' => 'a + 1']); // depends on A
        feRecord($activity->id, $userId, '2026-01-01', [$closed => 5, $total => 10]);

        // Deleting A leaves B's stored expression naming a calc field that no longer exists.
        app(DeleteCalculatedFieldAction::class)->execute($a);

        expect(fn () => app(FormulaEvaluator::class)->evaluateForPeriod($b->refresh(), '2026-01-01'))
            ->toThrow(UnknownFormulaReference::class);
    });
});
