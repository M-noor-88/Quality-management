<?php

declare(strict_types=1);

namespace App\Modules\Forms\Support;

use App\Modules\Forms\Models\Field;
use Illuminate\Support\Collection;

/**
 * Serializes fields into the flat, camelCased shape the editor + preview consume — shared by
 * the standalone Activity page and Wizard Step 3 so both render from one contract.
 */
final class FieldData
{
    /**
     * @return array<string, mixed>
     */
    public static function one(Field $field): array
    {
        return [
            'id' => $field->id,
            'activityId' => $field->activity_id,
            'name' => $field->name,
            'technicalName' => $field->technical_name,
            'type' => $field->type->value,
            'isRequired' => $field->is_required,
            'requiresEvidence' => $field->requires_evidence,
            'showInDashboard' => $field->show_in_dashboard,
            'showInReport' => $field->show_in_report,
            'validationRules' => (object) ($field->validation_rules ?? []),
            'hasValues' => $field->has_values,
            'sortOrder' => $field->sort_order,
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public static function forActivity(int $activityId): Collection
    {
        return Field::query()
            ->where('activity_id', $activityId)
            ->orderBy('sort_order')->orderBy('id')
            ->get()
            ->map(self::one(...));
    }

    /**
     * Every field in the tenant (for Wizard Step 3, which filters client-side by activity).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function all(): Collection
    {
        return Field::query()
            ->orderBy('activity_id')->orderBy('sort_order')->orderBy('id')
            ->get()
            ->map(self::one(...));
    }
}
