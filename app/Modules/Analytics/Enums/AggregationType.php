<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Enums;

/**
 * How a widget folds many values into one (native `aggregation_type` enum, ERD §3). For field
 * sources this maps straight to a PostgreSQL aggregate over `numeric_value` (DB-side, Arch §8.3);
 * for calc sources the same fold is applied in PHP across the engine's per-period results.
 */
enum AggregationType: string
{
    case Sum = 'sum';
    case Count = 'count';
    case Avg = 'avg';
    case Min = 'min';
    case Max = 'max';

    /** The SQL aggregate function name (whitelisted — never interpolate raw input). */
    public function sqlFunction(): string
    {
        return match ($this) {
            self::Sum => 'sum',
            self::Count => 'count',
            self::Avg => 'avg',
            self::Min => 'min',
            self::Max => 'max',
        };
    }

    /**
     * Fold a list of finite values the same way the SQL aggregate would (calc sources, where each
     * period value comes from the evaluator, not a column). Empty input → null (except COUNT = 0).
     *
     * @param  list<float>  $values
     */
    public function fold(array $values): ?float
    {
        if ($this === self::Count) {
            return (float) count($values);
        }

        if ($values === []) {
            return null;
        }

        return match ($this) {
            self::Sum => array_sum($values),
            self::Avg => array_sum($values) / count($values),
            self::Min => min($values),
            self::Max => max($values),
            self::Count => (float) count($values),
        };
    }
}
