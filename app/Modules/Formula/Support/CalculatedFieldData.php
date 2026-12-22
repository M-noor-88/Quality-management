<?php

declare(strict_types=1);

namespace App\Modules\Formula\Support;

use App\Modules\Formula\Models\CalculatedField;
use Illuminate\Support\Collection;

/**
 * Serializes calculated fields into the flat, camelCased shape the formula editor consumes —
 * shared by the standalone Activity page and Wizard Step 5a so both render from one contract.
 * Presentation only (no logic); mirrors Forms\Support\FieldData.
 */
final class CalculatedFieldData
{
    /**
     * @return array<string, mixed>
     */
    public static function one(CalculatedField $field): array
    {
        return [
            'id' => $field->id,
            'activityId' => $field->activity_id,
            'name' => $field->name,
            'technicalName' => $field->technical_name,
            'expression' => $field->expression,
            'outputType' => $field->output_type->value,
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public static function forActivity(int $activityId): Collection
    {
        return CalculatedField::query()
            ->where('activity_id', $activityId)
            ->orderBy('name')
            ->get()
            ->map(self::one(...));
    }

    /**
     * Every calculated field in the tenant (for Wizard Step 5a, which filters client-side).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function all(): Collection
    {
        return CalculatedField::query()
            ->orderBy('activity_id')->orderBy('name')
            ->get()
            ->map(self::one(...));
    }
}
