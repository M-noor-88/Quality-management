<?php

declare(strict_types=1);

namespace App\Modules\Forms\Rules;

use App\Modules\Forms\Models\Field;
use App\Modules\Formula\Models\CalculatedField;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A technical name must be unique within its activity across **both** `fields` and
 * `calculated_fields` — a formula resolves an identifier against the two tables together, so a
 * name taken by either side would make `(closed / total) * 100` ambiguous.
 *
 * The database can only enforce uniqueness per table, which is why this lives in the request:
 * an author who types a name already in use gets a field error, not a 500 from the unique index.
 */
final class UniqueTechnicalName implements ValidationRule
{
    public function __construct(private readonly int $activityId) {}

    /**
     * @param  Closure(string): void  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        $takenByField = Field::query()
            ->where('activity_id', $this->activityId)
            ->where('technical_name', $value)
            ->exists();

        $takenByCalculated = CalculatedField::query()
            ->where('activity_id', $this->activityId)
            ->where('technical_name', $value)
            ->exists();

        if ($takenByField || $takenByCalculated) {
            $fail('This technical name is already used by another field on this activity.');
        }
    }
}
