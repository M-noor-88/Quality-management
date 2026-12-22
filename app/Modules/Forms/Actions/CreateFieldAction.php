<?php

declare(strict_types=1);

namespace App\Modules\Forms\Actions;

use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Models\Field;
use App\Modules\Forms\Services\FieldValidationBuilder;
use App\Modules\Forms\Services\TechnicalNameGenerator;
use Illuminate\Support\Facades\DB;

/**
 * Creates a field on an activity (Wizard Step 3): settles the `technical_name`, appends
 * `sort_order`, and assembles a whitelisted `validation_rules`. Audited via LogsActivity.
 *
 * The author may supply `technical_name` (format + uniqueness already checked by the request);
 * otherwise one is slugged from the display name and disambiguated. Both paths exist because the
 * slug of a non-Latin name is a transliteration — usable, but not what anyone wants to type into
 * a formula.
 */
final class CreateFieldAction
{
    public function __construct(private readonly TechnicalNameGenerator $names) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function execute(int $activityId, array $attributes): Field
    {
        return DB::transaction(function () use ($activityId, $attributes): Field {
            $type = $attributes['type'] instanceof FieldType
                ? $attributes['type']
                : FieldType::from((string) $attributes['type']);

            $chosen = trim((string) ($attributes['technical_name'] ?? ''));

            $technicalName = $chosen !== ''
                ? $chosen
                : $this->names->generate(
                    (string) $attributes['name'],
                    $this->existingTechnicalNames($activityId),
                );

            $sortOrder = (int) Field::query()->where('activity_id', $activityId)->max('sort_order') + 1;

            return Field::query()->create([
                'activity_id' => $activityId,
                'name' => $attributes['name'],
                'technical_name' => $technicalName,
                'type' => $type,
                'is_required' => (bool) ($attributes['is_required'] ?? false),
                'requires_evidence' => (bool) ($attributes['requires_evidence'] ?? false),
                'show_in_dashboard' => (bool) ($attributes['show_in_dashboard'] ?? false),
                'show_in_report' => (bool) ($attributes['show_in_report'] ?? false),
                'validation_rules' => FieldValidationBuilder::fromInput($type, $attributes),
                'default_value' => $attributes['default_value'] ?? null,
                'sort_order' => $sortOrder,
            ]);
        });
    }

    /**
     * Technical names already taken in this activity — across fields AND calculated_fields,
     * so a generated name never collides with either (DB can't span two tables). The
     * calculated_fields table arrives in Sprint 7; it is only consulted once it exists.
     *
     * @return list<string>
     */
    private function existingTechnicalNames(int $activityId): array
    {
        $names = Field::query()->where('activity_id', $activityId)->pluck('technical_name')->all();

        if (DB::selectOne("SELECT to_regclass('calculated_fields') AS t")?->t !== null) {
            $names = array_merge($names, DB::table('calculated_fields')
                ->where('activity_id', $activityId)
                ->pluck('technical_name')
                ->all());
        }

        return $names;
    }
}
