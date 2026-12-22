<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Forms\Actions\CreateFieldAction;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\Field;
use App\Modules\Forms\Models\FieldValue;
use App\Modules\Forms\Support\RecordData;
use App\Modules\Forms\Support\RecordFilters;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Tenancy\Models\Tenant;

/*
| Data entry (ERD §5.C): the {v:…} envelope, numeric_value denormalization, upsert, has_values
| flip, dynamic validation through FieldValidationBuilder, and the permission × department gate.
*/

/**
 * Seed one activity (in department "Quality") with a number (required, 0–100), a percentage, a
 * text and a boolean field. Returns the relevant ids.
 *
 * @return array{dept: int, otherDept: int, activity: int}
 */
function recordSeed(Tenant $tenant): array
{
    return $tenant->run(function (): array {
        $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])->id;
        $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id;
        $otherDept = app(CreateDepartmentAction::class)->execute(['name' => 'Safety', 'code' => 'HS'])->id;
        $process = app(CreateProcessAction::class)->execute([
            'management_system_id' => $ms, 'department_id' => $dept, 'name' => 'Audits', 'code' => 'PRC-1',
        ])->id;
        $activity = app(CreateActivityAction::class)->execute([
            'process_id' => $process, 'name' => 'Audit log', 'code' => 'ACT-1',
        ])->id;

        app(CreateFieldAction::class)->execute($activity, ['name' => 'Count', 'type' => FieldType::Number, 'is_required' => true, 'min' => 0, 'max' => 100]);
        app(CreateFieldAction::class)->execute($activity, ['name' => 'Rate', 'type' => FieldType::Percentage]);
        app(CreateFieldAction::class)->execute($activity, ['name' => 'Note', 'type' => FieldType::Text]);
        app(CreateFieldAction::class)->execute($activity, ['name' => 'Ok', 'type' => FieldType::Boolean]);

        return ['dept' => $dept, 'otherDept' => $otherDept, 'activity' => $activity];
    });
}

it('stores the {v:…} envelope and fills numeric_value only for numeric fields', function () {
    $seed = recordSeed($this->tenant);
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/data-entry/activities/{$seed['activity']}/records", [
            'period_date' => '2026-05-01',
            'values' => ['count' => 5, 'rate' => 50, 'note' => 'hi', 'ok' => '1'],
        ])
        ->assertRedirect();

    $byTech = $this->tenant->run(
        fn () => FieldValue::query()->with('field')->get()->keyBy(fn (FieldValue $v) => $v->field->technical_name)
    );

    expect($byTech['count']->value)->toBe(['v' => 5]);
    expect((float) $byTech['count']->numeric_value)->toBe(5.0);
    expect($byTech['rate']->value)->toBe(['v' => 50]);
    expect((float) $byTech['rate']->numeric_value)->toBe(50.0);
    expect($byTech['note']->value)->toBe(['v' => 'hi']);
    expect($byTech['note']->numeric_value)->toBeNull();
    expect($byTech['ok']->value)->toBe(['v' => true]);
    expect($byTech['ok']->numeric_value)->toBeNull();
});

it('flips has_values on first entry and upserts on re-save', function () {
    $seed = recordSeed($this->tenant);
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    expect($this->tenant->run(fn () => Field::query()->where('technical_name', 'count')->value('has_values')))->toBeFalse();

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/data-entry/activities/{$seed['activity']}/records", [
            'period_date' => '2026-05-01',
            'values' => ['count' => 5],
        ])->assertRedirect();

    expect($this->tenant->run(fn () => Field::query()->where('technical_name', 'count')->value('has_values')))->toBeTrue();

    $recordId = $this->tenant->run(fn () => ActivityRecord::query()->value('id'));
    $countFieldId = $this->tenant->run(fn () => Field::query()->where('technical_name', 'count')->value('id'));

    // Re-saving the same record updates the value in place (no duplicate field_value rows).
    $this->actingAsTenant($admin)
        ->put("http://acme.localhost/data-entry/records/{$recordId}", [
            'period_date' => '2026-05-01',
            'values' => ['count' => 9],
        ])->assertRedirect();

    $countValues = $this->tenant->run(fn () => FieldValue::query()->where('field_id', $countFieldId)->get());
    expect($countValues)->toHaveCount(1);
    expect((float) $countValues->first()->numeric_value)->toBe(9.0);
});

it('skips fields not defined on the activity', function () {
    $seed = recordSeed($this->tenant);
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/data-entry/activities/{$seed['activity']}/records", [
            'period_date' => '2026-05-01',
            'values' => ['count' => 5, 'ghost' => 'nope'],
        ])->assertRedirect();

    // Only the one provided, known field is stored.
    expect($this->tenant->run(fn () => FieldValue::query()->count()))->toBe(1);
});

it('validates required and range through the builder', function () {
    $seed = recordSeed($this->tenant);
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $url = "http://acme.localhost/data-entry/activities/{$seed['activity']}/records";

    // Missing the required Count.
    $this->actingAsTenant($admin)
        ->post($url, ['period_date' => '2026-05-01', 'values' => ['note' => 'x']])
        ->assertSessionHasErrors('values.count');

    // Count above the configured max (100).
    $this->actingAsTenant($admin)
        ->post($url, ['period_date' => '2026-05-01', 'values' => ['count' => 150]])
        ->assertSessionHasErrors('values.count');

    expect($this->tenant->run(fn () => ActivityRecord::query()->count()))->toBe(0);
});

it('lets a contributor add a record for their own department', function () {
    $seed = recordSeed($this->tenant);
    $contributor = $this->makeUser('contributor', [$seed['dept']], 'c@acme.test');

    $this->actingAsTenant($contributor)
        ->post("http://acme.localhost/data-entry/activities/{$seed['activity']}/records", [
            'period_date' => '2026-05-01',
            'values' => ['count' => 3],
        ])->assertRedirect();

    expect($this->tenant->run(fn () => ActivityRecord::query()->count()))->toBe(1);
});

it('forbids a contributor from adding a record outside their department', function () {
    $seed = recordSeed($this->tenant);
    $outsider = $this->makeUser('contributor', [$seed['otherDept']], 'out@acme.test');

    $this->actingAsTenant($outsider)
        ->post("http://acme.localhost/data-entry/activities/{$seed['activity']}/records", [
            'period_date' => '2026-05-01',
            'values' => ['count' => 3],
        ])->assertForbidden();

    expect($this->tenant->run(fn () => ActivityRecord::query()->count()))->toBe(0);
});

it('forbids a viewer from adding records', function () {
    $seed = recordSeed($this->tenant);
    $viewer = $this->makeUser('viewer', [$seed['dept']], 'v@acme.test');

    $this->actingAsTenant($viewer)
        ->post("http://acme.localhost/data-entry/activities/{$seed['activity']}/records", [
            'period_date' => '2026-05-01',
            'values' => ['count' => 3],
        ])->assertForbidden();
});

it('enforces edit_own — a contributor edits only the records they created', function () {
    $seed = recordSeed($this->tenant);
    $author = $this->makeUser('contributor', [$seed['dept']], 'author@acme.test');
    $other = $this->makeUser('contributor', [$seed['dept']], 'other@acme.test');

    $this->actingAsTenant($author)
        ->post("http://acme.localhost/data-entry/activities/{$seed['activity']}/records", [
            'period_date' => '2026-05-01',
            'values' => ['count' => 3],
        ])->assertRedirect();

    $recordId = $this->tenant->run(fn () => ActivityRecord::query()->value('id'));

    // A different contributor cannot edit someone else's record.
    $this->actingAsTenant($other)
        ->put("http://acme.localhost/data-entry/records/{$recordId}", [
            'period_date' => '2026-05-01',
            'values' => ['count' => 7],
        ])->assertForbidden();

    // The author can.
    $this->actingAsTenant($author)
        ->put("http://acme.localhost/data-entry/records/{$recordId}", [
            'period_date' => '2026-05-01',
            'values' => ['count' => 7],
        ])->assertRedirect();
});

it('filters the record history by date range, contributor and status', function () {
    $seed = recordSeed($this->tenant);
    $alice = $this->makeUser('admin', email: 'alice@acme.test');
    $bob = $this->makeUser('contributor', [$seed['dept']], 'bob@acme.test');

    // Two records: an earlier submitted one by Alice, a later draft by Bob.
    [$rA, $rB] = $this->tenant->run(function () use ($seed, $alice, $bob): array {
        $a = ActivityRecord::query()->create([
            'activity_id' => $seed['activity'], 'period_date' => '2026-01-15',
            'status' => 'submitted', 'created_by' => $alice->id,
        ]);
        $b = ActivityRecord::query()->create([
            'activity_id' => $seed['activity'], 'period_date' => '2026-03-20',
            'status' => 'draft', 'created_by' => $bob->id,
        ]);

        return [$a->id, $b->id];
    });

    $ids = fn (RecordFilters $f): array => $this->tenant->run(
        fn (): array => collect(RecordData::forActivity($seed['activity'], $f))->pluck('id')->all()
    );

    // Unfiltered → both, newest period first.
    expect($ids(new RecordFilters))->toBe([$rB, $rA]);
    // Date range narrows by period_date (inclusive).
    expect($ids(new RecordFilters(from: '2026-02-01')))->toBe([$rB]);
    expect($ids(new RecordFilters(to: '2026-02-01')))->toBe([$rA]);
    // Contributor and status each narrow independently.
    expect($ids(new RecordFilters(createdById: $bob->id)))->toBe([$rB]);
    expect($ids(new RecordFilters(status: 'submitted')))->toBe([$rA]);
});

it('lists real contributors and the statuses as filter options', function () {
    $seed = recordSeed($this->tenant);
    $alice = $this->makeUser('admin', email: 'alice@acme.test');
    $this->makeUser('contributor', [$seed['dept']], 'bob@acme.test'); // no records → not an option

    $this->tenant->run(fn () => ActivityRecord::query()->create([
        'activity_id' => $seed['activity'], 'period_date' => '2026-01-15',
        'status' => 'submitted', 'created_by' => $alice->id,
    ]));

    $options = $this->tenant->run(fn (): array => RecordData::filterOptions($seed['activity']));

    expect(collect($options['users'])->pluck('id')->all())->toBe([$alice->id]); // only Alice has entered data
    expect(collect($options['statuses'])->pluck('value')->all())->toBe(['draft', 'submitted']);
});

it('deletes a record and its values', function () {
    $seed = recordSeed($this->tenant);
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/data-entry/activities/{$seed['activity']}/records", [
            'period_date' => '2026-05-01',
            'values' => ['count' => 5],
        ])->assertRedirect();

    $recordId = $this->tenant->run(fn () => ActivityRecord::query()->value('id'));

    $this->actingAsTenant($admin)
        ->delete("http://acme.localhost/data-entry/records/{$recordId}")
        ->assertRedirect();

    expect($this->tenant->run(fn () => ActivityRecord::query()->count()))->toBe(0);
    expect($this->tenant->run(fn () => FieldValue::query()->count()))->toBe(0);
});
