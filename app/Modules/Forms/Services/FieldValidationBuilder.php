<?php

declare(strict_types=1);

namespace App\Modules\Forms\Services;

use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Models\Field;
use Illuminate\Validation\Rule;

/**
 * Bridges a field's stored `validation_rules` and Laravel validation — in BOTH directions,
 * and on a strict whitelist so a tampered/legacy JSON blob can never inject arbitrary rules:
 *
 *  - fromInput(): request input → the minimal stored shape ({min,max,allowed_values}) per type.
 *  - build():     a field → the Laravel rules for ONE end-user value (used by data entry, S6).
 *
 * The only keys ever read are `min`, `max`, `allowed_values`; everything else is ignored.
 */
final class FieldValidationBuilder
{
    /**
     * Assemble the `validation_rules` to persist, keeping only the keys the type supports.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function fromInput(FieldType $type, array $input): array
    {
        $rules = [];

        if ($type->supportsMinMax()) {
            if (self::filled($input, 'min')) {
                $rules['min'] = (float) $input['min'];
            }
            if (self::filled($input, 'max')) {
                $rules['max'] = (float) $input['max'];
            }
        }

        if ($type->supportsAllowedValues()) {
            $values = array_values(array_filter(
                array_map(static fn ($v): string => trim((string) $v), (array) ($input['allowed_values'] ?? [])),
                static fn (string $v): bool => $v !== '',
            ));
            $rules['allowed_values'] = $values;
        }

        return $rules;
    }

    /**
     * The Laravel rule set for a single value of this field.
     *
     * @return list<\Illuminate\Contracts\Validation\Rule|string>
     */
    public function build(Field $field): array
    {
        $rules = [$field->is_required ? 'required' : 'nullable'];
        $vr = $field->validation_rules ?? [];

        return [...$rules, ...$this->typeRules($field->type, $vr)];
    }

    /**
     * @param  array<string, mixed>  $vr
     * @return list<\Illuminate\Contracts\Validation\Rule|string>
     */
    private function typeRules(FieldType $type, array $vr): array
    {
        return match ($type) {
            FieldType::Number => $this->numeric($vr),
            FieldType::Percentage => $this->numeric($vr + ['min' => 0, 'max' => 100]),
            FieldType::Text => ['string'],
            FieldType::Date => ['date'],
            FieldType::Dropdown => $this->oneOf($vr),
            FieldType::Boolean => ['boolean'],
            FieldType::File => [], // file values are handled by the Evidence module (Sprint 6)
        };
    }

    /**
     * @param  array<string, mixed>  $vr
     * @return list<string>
     */
    private function numeric(array $vr): array
    {
        $rules = ['numeric'];
        if (self::filled($vr, 'min')) {
            $rules[] = 'min:'.(float) $vr['min'];
        }
        if (self::filled($vr, 'max')) {
            $rules[] = 'max:'.(float) $vr['max'];
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $vr
     * @return list<\Illuminate\Contracts\Validation\Rule|string>
     */
    private function oneOf(array $vr): array
    {
        $values = array_values(array_filter(
            array_map(static fn ($v): string => (string) $v, (array) ($vr['allowed_values'] ?? [])),
            static fn (string $v): bool => $v !== '',
        ));

        return $values === [] ? ['string'] : ['string', Rule::in($values)];
    }

    /**
     * @param  array<string, mixed>  $source
     */
    private static function filled(array $source, string $key): bool
    {
        return array_key_exists($key, $source) && $source[$key] !== null && $source[$key] !== '';
    }
}
