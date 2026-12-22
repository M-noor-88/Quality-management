<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Forms\Actions\CreateFieldAction;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Formula\Actions\CreateCalculatedFieldAction;
use App\Modules\Formula\Enums\OutputType;
use App\Modules\Formula\Models\CalculatedField;
use App\Modules\Formula\Models\FormulaDependency;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Structure\Models\Activity;
use App\Modules\Tenancy\Models\Tenant;

/*
| Calculated fields over HTTP (ERD §5.D): create persists row + AST + dependencies, cycles are
| rejected, technical_name disambiguates against fields, delete warns about dependents, the
| endpoints are admin-only, and the preview JSON endpoint surfaces results + friendly errors.
*/

// Seed an activity with two numeric fields (`closed`, `total`); returns the activity id.
function cfcSeed(Tenant $tenant): int
{
    return $tenant->run(function (): int {
        $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])->id;
        $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id;
        $process = app(CreateProcessAction::class)->execute([
            'management_system_id' => $ms, 'department_id' => $dept, 'name' => 'Audits', 'code' => 'PRC-1',
        ])->id;
        $activity = app(CreateActivityAction::class)->execute([
            'process_id' => $process, 'name' => 'Audit log', 'code' => 'ACT-1',
        ])->id;

        app(CreateFieldAction::class)->execute($activity, ['name' => 'Closed', 'type' => FieldType::Number]);
        app(CreateFieldAction::class)->execute($activity, ['name' => 'Total', 'type' => FieldType::Number]);

        return $activity;
    });
}

it('creates a calculated field with parsed AST and dependencies', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = cfcSeed($this->tenant);

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/structure/activities/{$activityId}/calculated-fields", [
            'name' => 'Closure Rate',
            'expression' => '(closed/total)*100',
            'output_type' => 'percentage',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $row = $this->tenant->run(function (): array {
        $calc = CalculatedField::query()->with('dependencies.field')->firstOrFail();

        return [
            'technical_name' => $calc->technical_name,
            'output_type' => $calc->output_type,
            'ast_type' => $calc->parsed_ast['type'],
            'dep_count' => $calc->dependencies->count(),
            'dep_fields' => $calc->dependencies->map(fn (FormulaDependency $d) => $d->field?->technical_name)->sort()->values()->all(),
        ];
    });

    expect($row['technical_name'])->toBe('closure_rate');
    expect($row['output_type'])->toBe(OutputType::Percentage);
    expect($row['ast_type'])->toBe('bin');
    expect($row['dep_count'])->toBe(2);          // closed + total, via the dependencies() relation
    expect($row['dep_fields'])->toBe(['closed', 'total']); // resolved via FormulaDependency::field()
});

it('rejects a circular reference on update', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = cfcSeed($this->tenant);

    $aId = $this->tenant->run(function () use ($activityId): int {
        $activity = Activity::findOrFail($activityId);
        $a = app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'A', 'expression' => 'closed + 1']);
        app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'B', 'expression' => 'a + 1']); // depends on A

        return $a->id;
    });

    // Editing A to depend on B closes the loop A → B → A.
    $this->actingAsTenant($admin)
        ->put("http://acme.localhost/structure/calculated-fields/{$aId}", ['name' => 'A', 'expression' => 'b + 1'])
        ->assertSessionHasErrors('expression');

    expect($this->tenant->run(fn () => CalculatedField::query()->find($aId)->expression))->toBe('closed + 1');
});

it('disambiguates technical_name against an existing field', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = cfcSeed($this->tenant);
    $this->tenant->run(fn () => app(CreateFieldAction::class)->execute($activityId, ['name' => 'Rate', 'type' => FieldType::Number]));

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/structure/activities/{$activityId}/calculated-fields", [
            'name' => 'Rate', 'expression' => 'closed + 1',
        ])
        ->assertRedirect();

    expect($this->tenant->run(fn () => CalculatedField::query()->value('technical_name')))->toBe('rate_2');
});

it('takes an author-supplied technical_name verbatim', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = cfcSeed($this->tenant);

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/structure/activities/{$activityId}/calculated-fields", [
            'name' => 'نسبة تحقيق المقاومة',
            'technical_name' => 'strength_ratio',
            'expression' => '(closed / total) * 100',
            'output_type' => 'percentage',
        ])
        ->assertRedirect();

    $calc = $this->tenant->run(fn () => CalculatedField::query()->sole());
    expect($calc->technical_name)->toBe('strength_ratio')
        ->and($calc->name)->toBe('نسبة تحقيق المقاومة');
});

it('rejects a technical_name that collides with a field on the same activity', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = cfcSeed($this->tenant);

    // `closed` is a Field; a formula identifier must resolve to exactly one of the two tables.
    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/structure/activities/{$activityId}/calculated-fields", [
            'name' => 'Rate', 'technical_name' => 'closed', 'expression' => 'closed + 1',
        ])
        ->assertSessionHasErrors('technical_name');

    expect($this->tenant->run(fn () => CalculatedField::query()->count()))->toBe(0);
});

it('rejects a technical_name that is not a formula identifier', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = cfcSeed($this->tenant);

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/structure/activities/{$activityId}/calculated-fields", [
            'name' => 'Rate', 'technical_name' => 'Closure Rate', 'expression' => 'closed + 1',
        ])
        ->assertSessionHasErrors('technical_name');
});

it('keeps technical_name immutable and rebuilds dependencies on update', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = cfcSeed($this->tenant);

    $id = $this->tenant->run(function () use ($activityId): int {
        $activity = Activity::findOrFail($activityId);

        return app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'Rate', 'expression' => 'closed'])->id;
    });

    $this->actingAsTenant($admin)
        ->put("http://acme.localhost/structure/calculated-fields/{$id}", ['name' => 'New Rate', 'expression' => 'closed + total'])
        ->assertRedirect()
        ->assertSessionHas('success');

    [$calc, $depCount] = $this->tenant->run(function () use ($id): array {
        $calc = CalculatedField::query()->findOrFail($id);

        return [$calc, FormulaDependency::query()->where('calculated_field_id', $id)->count()];
    });

    expect($calc->technical_name)->toBe('rate'); // unchanged
    expect($calc->name)->toBe('New Rate');
    expect($depCount)->toBe(2); // closed + total
});

it('warns about dependent formulas on delete', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = cfcSeed($this->tenant);

    [$aId, $bId] = $this->tenant->run(function () use ($activityId): array {
        $activity = Activity::findOrFail($activityId);
        $a = app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'A', 'expression' => 'closed + 1']);
        $b = app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'B', 'expression' => 'a + 1']);

        return [$a->id, $b->id];
    });

    $this->actingAsTenant($admin)
        ->delete("http://acme.localhost/structure/calculated-fields/{$aId}")
        ->assertRedirect()
        ->assertSessionHas('warning');

    $state = $this->tenant->run(fn () => [
        'a' => CalculatedField::query()->find($aId),
        'b' => CalculatedField::query()->find($bId),
    ]);
    expect($state['a'])->toBeNull();
    expect($state['b'])->not->toBeNull();
});

it('forbids a non-admin from managing calculated fields', function () {
    $manager = $this->makeUser('manager', email: 'manager@acme.test');
    $activityId = cfcSeed($this->tenant);

    $this->actingAsTenant($manager)
        ->post("http://acme.localhost/structure/activities/{$activityId}/calculated-fields", [
            'name' => 'Rate', 'expression' => 'closed + 1',
        ])
        ->assertForbidden();
});

it('previews a valid expression with sample values', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = cfcSeed($this->tenant);

    $this->actingAsTenant($admin)
        ->postJson("http://acme.localhost/structure/activities/{$activityId}/calculated-fields/preview", [
            'expression' => '(closed/total)*100',
            'sample_values' => ['closed' => 7, 'total' => 8],
        ])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('result', 87.5)
        ->assertJsonCount(2, 'dependencies');
});

it('preview surfaces a syntax error', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = cfcSeed($this->tenant);

    $this->actingAsTenant($admin)
        ->postJson("http://acme.localhost/structure/activities/{$activityId}/calculated-fields/preview", ['expression' => '(1+'])
        ->assertOk()
        ->assertJsonPath('ok', false)
        ->assertJsonPath('error.type', 'syntax');
});

it('preview surfaces an unknown reference', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = cfcSeed($this->tenant);

    $this->actingAsTenant($admin)
        ->postJson("http://acme.localhost/structure/activities/{$activityId}/calculated-fields/preview", ['expression' => 'nope + 1'])
        ->assertOk()
        ->assertJsonPath('ok', false)
        ->assertJsonPath('error.type', 'unknown_reference');
});

it('preview surfaces a cycle for the edited formula', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = cfcSeed($this->tenant);

    $aId = $this->tenant->run(function () use ($activityId): int {
        $activity = Activity::findOrFail($activityId);
        $a = app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'A', 'expression' => 'closed + 1']);
        app(CreateCalculatedFieldAction::class)->execute($activity, ['name' => 'B', 'expression' => 'a + 1']);

        return $a->id;
    });

    $this->actingAsTenant($admin)
        ->postJson("http://acme.localhost/structure/activities/{$activityId}/calculated-fields/preview", [
            'expression' => 'b + 1',
            'exclude_formula_id' => $aId,
        ])
        ->assertOk()
        ->assertJsonPath('ok', false)
        ->assertJsonPath('error.type', 'cycle');
});
