<?php

declare(strict_types=1);

namespace App\Modules\Forms\Actions;

use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Exceptions\FieldTypeLockedException;
use App\Modules\Forms\Models\Field;
use App\Modules\Forms\Services\FieldValidationBuilder;

/**
 * Updates a field's display name, toggles, type and validation rules. `technical_name` is
 * never changed (formulas depend on it). Changing the type once the field has saved data is
 * rejected (R19). Audited via LogsActivity.
 */
final class UpdateFieldAction
{
    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws FieldTypeLockedException
     */
    public function execute(Field $field, array $attributes): Field
    {
        $type = isset($attributes['type'])
            ? ($attributes['type'] instanceof FieldType ? $attributes['type'] : FieldType::from((string) $attributes['type']))
            : $field->type;

        if ($field->has_values && $type !== $field->type) {
            throw new FieldTypeLockedException($field->name);
        }

        $field->update([
            'name' => $attributes['name'] ?? $field->name,
            'type' => $type,
            'is_required' => (bool) ($attributes['is_required'] ?? false),
            'requires_evidence' => (bool) ($attributes['requires_evidence'] ?? false),
            'show_in_dashboard' => (bool) ($attributes['show_in_dashboard'] ?? false),
            'show_in_report' => (bool) ($attributes['show_in_report'] ?? false),
            'validation_rules' => FieldValidationBuilder::fromInput($type, $attributes),
            'default_value' => $attributes['default_value'] ?? null,
        ]);

        return $field;
    }
}
