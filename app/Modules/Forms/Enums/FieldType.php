<?php

declare(strict_types=1);

namespace App\Modules\Forms\Enums;

/**
 * The 7 dynamic field types (native `field_type` enum, ERD §3). The helpers describe which
 * validation affordances each type exposes — the single source the validation builder and
 * the editor both follow.
 */
enum FieldType: string
{
    case Number = 'number';
    case Percentage = 'percentage';
    case Text = 'text';
    case Date = 'date';
    case Dropdown = 'dropdown';
    case Boolean = 'boolean';
    case File = 'file';

    public function label(): string
    {
        return match ($this) {
            self::Number => 'Number',
            self::Percentage => 'Percentage',
            self::Text => 'Text',
            self::Date => 'Date',
            self::Dropdown => 'Dropdown',
            self::Boolean => 'Yes / No',
            self::File => 'File',
        };
    }

    /** Numeric range (min/max) applies. */
    public function supportsMinMax(): bool
    {
        return in_array($this, [self::Number, self::Percentage], true);
    }

    /** A fixed list of allowed values applies (dropdown). */
    public function supportsAllowedValues(): bool
    {
        return $this === self::Dropdown;
    }

    /** Produces a numeric value (denormalized into field_values.numeric_value in Sprint 6). */
    public function isNumeric(): bool
    {
        return in_array($this, [self::Number, self::Percentage], true);
    }

    /**
     * Choice-like types whose distinct stored values form a meaningful distribution — a widget can
     * break them down by value (each value → a pie slice / bar / table row with its share). Excludes
     * `date` (naturally a time-series) and `file` (surfaced as download links, not counted).
     */
    public function isCategorical(): bool
    {
        return in_array($this, [self::Dropdown, self::Boolean, self::Text], true);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $t): string => $t->value, self::cases());
    }
}
