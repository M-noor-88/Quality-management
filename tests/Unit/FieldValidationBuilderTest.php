<?php

declare(strict_types=1);

use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Models\Field;
use App\Modules\Forms\Services\FieldValidationBuilder;
use Illuminate\Validation\Rules\In;

/*
| FieldValidationBuilder: whitelist-only mapping in both directions. Arbitrary keys must
| never survive (security — R-8/guardrail).
*/

it('keeps only the keys a type supports when assembling stored rules', function () {
    // Number supports min/max, not allowed_values; the bogus key is dropped.
    expect(FieldValidationBuilder::fromInput(FieldType::Number, [
        'min' => 0, 'max' => 100, 'allowed_values' => ['x'], 'evil' => 'DROP TABLE',
    ]))->toBe(['min' => 0.0, 'max' => 100.0]);

    // Dropdown supports allowed_values (blanks filtered), not min.
    expect(FieldValidationBuilder::fromInput(FieldType::Dropdown, [
        'allowed_values' => ['A', '', 'B'], 'min' => 5,
    ]))->toBe(['allowed_values' => ['A', 'B']]);

    // Text supports neither.
    expect(FieldValidationBuilder::fromInput(FieldType::Text, [
        'min' => 1, 'max' => 9, 'allowed_values' => ['x'],
    ]))->toBe([]);
});

it('builds Laravel value rules per type', function () {
    $builder = new FieldValidationBuilder;
    $field = fn (FieldType $type, bool $required, array $vr = []): Field => new Field([
        'type' => $type, 'is_required' => $required, 'validation_rules' => $vr,
    ]);

    expect($builder->build($field(FieldType::Number, true, ['min' => 0, 'max' => 10])))
        ->toBe(['required', 'numeric', 'min:0', 'max:10']);

    expect($builder->build($field(FieldType::Percentage, true)))
        ->toBe(['required', 'numeric', 'min:0', 'max:100']);

    expect($builder->build($field(FieldType::Text, false)))->toBe(['nullable', 'string']);
    expect($builder->build($field(FieldType::Date, true)))->toBe(['required', 'date']);
    expect($builder->build($field(FieldType::Boolean, true)))->toBe(['required', 'boolean']);
    expect($builder->build($field(FieldType::File, false)))->toBe(['nullable']);
});

it('builds an In rule for dropdown allowed values', function () {
    $rules = (new FieldValidationBuilder)->build(new Field([
        'type' => FieldType::Dropdown,
        'is_required' => true,
        'validation_rules' => ['allowed_values' => ['Low', 'High']],
    ]));

    expect($rules[0])->toBe('required');
    expect($rules[1])->toBe('string');
    expect($rules[2])->toBeInstanceOf(In::class);
});
