<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Forms\Actions\CreateFieldAction;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Models\Field;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Tenancy\Models\Tenant;

/*
| Dynamic fields (ERD §5.C): all 7 types, auto technical_name (unique + regex), the type-lock
| once data exists (R19), reorder, gap-closing delete, and admin-only enforcement.
*/

function seedActivity(Tenant $tenant): int
{
    return $tenant->run(function (): int {
        $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])->id;
        $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id;
        $process = app(CreateProcessAction::class)->execute([
            'management_system_id' => $ms, 'department_id' => $dept, 'name' => 'Audits', 'code' => 'PRC-1',
        ])->id;

        return app(CreateActivityAction::class)->execute([
            'process_id' => $process, 'name' => 'Audit log', 'code' => 'ACT-1',
        ])->id;
    });
}

it('creates a field of every type', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = seedActivity($this->tenant);

    foreach (FieldType::cases() as $type) {
        $this->actingAsTenant($admin)
            ->post("http://acme.localhost/structure/activities/{$activityId}/fields", [
                'name' => 'Field '.$type->value,
                'type' => $type->value,
                'allowed_values' => $type === FieldType::Dropdown ? ['A', 'B'] : [],
            ])
            ->assertRedirect();
    }

    $types = $this->tenant->run(
        fn () => Field::query()->orderBy('id')->get()->map(fn (Field $f): string => $f->type->value)->all()
    );
    expect($types)->toEqualCanonicalizing(FieldType::values());
});

it('auto-generates a unique technical_name matching the regex', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = seedActivity($this->tenant);

    foreach (['Number of Audits', 'Number of Audits'] as $name) {
        $this->actingAsTenant($admin)
            ->post("http://acme.localhost/structure/activities/{$activityId}/fields", ['name' => $name, 'type' => 'number'])
            ->assertRedirect();
    }

    $names = $this->tenant->run(fn () => Field::query()->orderBy('id')->pluck('technical_name')->all());
    expect($names)->toBe(['number_of_audits', 'number_of_audits_2']);
    foreach ($names as $name) {
        expect($name)->toMatch('/^[a-z][a-z0-9_]*$/');
    }
});

it('takes an author-supplied technical_name verbatim', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = seedActivity($this->tenant);

    // The point of the feature: an Arabic display name would otherwise transliterate to
    // `rkm_alkhlt`, which nobody wants to type into a formula.
    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/structure/activities/{$activityId}/fields", [
            'name' => 'رقم الخلطة',
            'technical_name' => 'batch_no',
            'type' => 'text',
        ])
        ->assertRedirect();

    $field = $this->tenant->run(fn () => Field::query()->sole());
    expect($field->technical_name)->toBe('batch_no')
        ->and($field->name)->toBe('رقم الخلطة');
});

it('still generates a technical_name when none is supplied', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = seedActivity($this->tenant);

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/structure/activities/{$activityId}/fields", [
            'name' => 'Number of Audits', 'technical_name' => null, 'type' => 'number',
        ])
        ->assertRedirect();

    expect($this->tenant->run(fn () => Field::query()->value('technical_name')))->toBe('number_of_audits');
});

it('rejects a technical_name that is not a formula identifier', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = seedActivity($this->tenant);

    foreach (['Batch No', '2nd_batch', 'batch-no', 'رقم'] as $invalid) {
        $this->actingAsTenant($admin)
            ->post("http://acme.localhost/structure/activities/{$activityId}/fields", [
                'name' => 'Batch', 'technical_name' => $invalid, 'type' => 'text',
            ])
            ->assertSessionHasErrors('technical_name');
    }

    expect($this->tenant->run(fn () => Field::query()->count()))->toBe(0);
});

it('rejects a technical_name already used by another field on the activity', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = seedActivity($this->tenant);

    $this->tenant->run(fn () => app(CreateFieldAction::class)->execute($activityId, [
        'name' => 'Batch', 'type' => FieldType::Text, 'technical_name' => 'batch_no',
    ]));

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/structure/activities/{$activityId}/fields", [
            'name' => 'Another', 'technical_name' => 'batch_no', 'type' => 'text',
        ])
        ->assertSessionHasErrors('technical_name');

    expect($this->tenant->run(fn () => Field::query()->count()))->toBe(1);
});

it('rejects an invalid field type', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = seedActivity($this->tenant);

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/structure/activities/{$activityId}/fields", ['name' => 'X', 'type' => 'wormhole'])
        ->assertSessionHasErrors('type');
});

it('locks the type once the field has saved data (R19)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = seedActivity($this->tenant);

    $id = $this->tenant->run(fn () => app(CreateFieldAction::class)->execute($activityId, [
        'name' => 'Count', 'type' => FieldType::Number,
    ])->id);

    // Simulate first data entry (Sprint 6) flipping has_values.
    $this->tenant->run(fn () => Field::query()->whereKey($id)->update(['has_values' => true]));

    // Changing the type is rejected with a validation error on `type`.
    $this->actingAsTenant($admin)
        ->put("http://acme.localhost/structure/fields/{$id}", ['name' => 'Count', 'type' => 'text'])
        ->assertSessionHasErrors('type');
    expect($this->tenant->run(fn () => Field::query()->find($id)->type->value))->toBe('number');

    // A non-type edit still goes through.
    $this->actingAsTenant($admin)
        ->put("http://acme.localhost/structure/fields/{$id}", ['name' => 'Total count', 'type' => 'number'])
        ->assertRedirect();
    expect($this->tenant->run(fn () => Field::query()->find($id)->name))->toBe('Total count');
});

it('reorders fields, ignoring foreign ids', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = seedActivity($this->tenant);

    $ids = $this->tenant->run(fn () => collect(['A', 'B', 'C'])->map(
        fn (string $c) => app(CreateFieldAction::class)->execute($activityId, ['name' => "Field {$c}", 'type' => FieldType::Text])->id
    )->all());

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/fields/reorder', [
            'activity_id' => $activityId,
            'ordered_ids' => [$ids[2], $ids[0], $ids[1], 999999],
        ])
        ->assertRedirect();

    $order = $this->tenant->run(fn () => Field::query()->orderBy('sort_order')->pluck('id')->all());
    expect($order)->toBe([$ids[2], $ids[0], $ids[1]]);
});

it('closes sort_order gaps when a field is deleted', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = seedActivity($this->tenant);

    $ids = $this->tenant->run(fn () => collect(['A', 'B', 'C'])->map(
        fn (string $c) => app(CreateFieldAction::class)->execute($activityId, ['name' => "Field {$c}", 'type' => FieldType::Text])->id
    )->all());

    $this->actingAsTenant($admin)
        ->delete("http://acme.localhost/structure/fields/{$ids[1]}")
        ->assertRedirect();

    $sorts = $this->tenant->run(fn () => Field::query()->orderBy('sort_order')->pluck('sort_order')->all());
    expect($sorts)->toBe([0, 1]); // gap-free
});

it('renders the activity fields page for an admin', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $activityId = seedActivity($this->tenant);

    $this->actingAsTenant($admin)
        ->get("http://acme.localhost/structure/activities/{$activityId}/fields")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Structure/ActivityFields'));
});

it('forbids a non-admin from managing fields', function () {
    $manager = $this->makeUser('manager', email: 'manager@acme.test');
    $activityId = seedActivity($this->tenant);

    $this->actingAsTenant($manager)
        ->post("http://acme.localhost/structure/activities/{$activityId}/fields", ['name' => 'X', 'type' => 'text'])
        ->assertForbidden();

    $this->actingAsTenant($manager)
        ->get("http://acme.localhost/structure/activities/{$activityId}/fields")
        ->assertForbidden();
});
