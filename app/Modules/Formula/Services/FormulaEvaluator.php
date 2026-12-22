<?php

declare(strict_types=1);

namespace App\Modules\Formula\Services;

use App\Modules\Forms\Models\Field;
use App\Modules\Formula\Enums\FormulaFunction;
use App\Modules\Formula\Exceptions\CircularFormulaReference;
use App\Modules\Formula\Exceptions\UnknownFormulaReference;
use App\Modules\Formula\Models\CalculatedField;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Evaluates a formula AST (Arch §7.4/§7.6). Two entry points:
 *
 *  - evaluateAst($ast, $values): DB-less "what-if" preview — every identifier is a flat sample
 *    scalar (missing → null), so an aggregate over one value is that value. Mirrors the Sprint-8
 *    mathjs wrapper.
 *  - evaluateForPeriod($calc, $period): the authoritative path — reads field_values.numeric_value
 *    for the activity's records in a period. A bare field reference is the SUM of its values over
 *    the period (the default aggregate); explicit aggregates iterate the records; a calc-field
 *    reference is its own period value, resolved recursively with memoization + a reentrancy
 *    guard. Tenant isolation is structural (the tenant search_path), so no global scope applies.
 *
 * Semantics: division by zero → null (flagged and logged once at the public boundary); any null
 * operand propagates to null; aggregates skip nulls (all-null → null, COUNT = count of non-null);
 * comparisons yield 1.0/0.0; IF with a null condition → null.
 */
final class FormulaEvaluator
{
    private const MODE_PREVIEW = 'preview';

    private const MODE_PERIOD = 'period';

    private string $mode = self::MODE_PREVIEW;

    private bool $sawDivByZero = false;

    /** @var array<string, float|null> sample values, preview mode */
    private array $sampleValues = [];

    /** @var list<int> the period's activity_record ids, period mode */
    private array $recordIds = [];

    /** @var array<int, array<string, float|null>> recordId → technical_name → numeric value */
    private array $valuesByRecord = [];

    /** @var array<string, int> technical_name → field id (period mode) */
    private array $fieldIds = [];

    /** @var array<string, CalculatedField> technical_name → calc field (period mode) */
    private array $calcByName = [];

    /** @var array<int, float|null> memoized calc-field results within one evaluation */
    private array $memo = [];

    /** @var array<int, true> calc-field ids currently on the evaluation stack (reentrancy guard) */
    private array $stack = [];

    /**
     * DB-less preview. `$values` maps an identifier to a sample scalar (number/bool/null).
     *
     * @param  array<string, mixed>  $ast
     * @param  array<string, mixed>  $values
     */
    public function evaluateAst(array $ast, array $values = []): ?float
    {
        $this->mode = self::MODE_PREVIEW;
        $this->sawDivByZero = false;
        $this->sampleValues = array_map($this->toFloat(...), $values);

        $result = $this->evaluate($ast, null);
        $this->logDivByZero('preview');

        return $result;
    }

    /**
     * Authoritative evaluation of a calculated field for one period.
     */
    public function evaluateForPeriod(CalculatedField $calc, Carbon|string $period): ?float
    {
        $this->mode = self::MODE_PERIOD;
        $this->sawDivByZero = false;
        $this->memo = [];
        $this->stack = [];

        $this->loadPeriod($calc->activity_id, $period instanceof Carbon ? $period->toDateString() : $period);

        $result = $this->evaluateCalc($calc);
        $this->logDivByZero("calculated_field:{$calc->id}");

        return $result;
    }

    /**
     * Prepare every input the activity's formulas might read for this period: the record ids, a
     * record→field→value map (numeric_value), the field-name set, and the calc-field-by-name map
     * (so nested references resolve). All intra-activity (extraction never crosses activities).
     */
    private function loadPeriod(int $activityId, string $period): void
    {
        $this->recordIds = DB::table('activity_records')
            ->where('activity_id', $activityId)
            ->whereDate('period_date', $period)
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $this->valuesByRecord = [];
        if ($this->recordIds !== []) {
            $rows = DB::table('field_values as fv')
                ->join('fields as f', 'f.id', '=', 'fv.field_id')
                ->whereIn('fv.activity_record_id', $this->recordIds)
                ->get(['fv.activity_record_id as record_id', 'f.technical_name as name', 'fv.numeric_value as numeric_value']);

            foreach ($rows as $row) {
                $this->valuesByRecord[(int) $row->record_id][$row->name]
                    = $row->numeric_value === null ? null : (float) $row->numeric_value;
            }
        }

        $this->fieldIds = Field::query()->where('activity_id', $activityId)->pluck('id', 'technical_name')
            ->map(static fn ($id): int => (int) $id)->all();

        $this->calcByName = CalculatedField::query()->where('activity_id', $activityId)->get()
            ->keyBy('technical_name')->all();
    }

    /**
     * Evaluate one calculated field, memoized; the reentrancy guard turns any (data-corruption)
     * cycle that slipped past save-time detection into a CircularFormulaReference rather than
     * infinite recursion.
     */
    private function evaluateCalc(CalculatedField $calc): ?float
    {
        if (array_key_exists($calc->id, $this->memo)) {
            return $this->memo[$calc->id];
        }

        if (isset($this->stack[$calc->id])) {
            throw new CircularFormulaReference([...array_keys($this->stack), $calc->id]);
        }

        $this->stack[$calc->id] = true;
        $result = $this->evaluate($calc->parsed_ast, null);
        unset($this->stack[$calc->id]);

        return $this->memo[$calc->id] = $result;
    }

    /**
     * Core recursion. `$record` is null in period/arithmetic context (a bare field reference is
     * its period SUM); inside an aggregate it is the current record id (a field reference is that
     * record's value).
     *
     * @param  array<string, mixed>  $node
     */
    private function evaluate(array $node, int|string|null $record): ?float
    {
        return match ($node['type']) {
            'num' => (float) $node['value'],
            'id' => $this->resolveIdentifier((string) $node['name'], $record),
            'un' => $this->applyUnary((string) $node['op'], $this->evaluate($node['operand'], $record)),
            'bin' => $this->applyBinary((string) $node['op'], $this->evaluate($node['left'], $record), $this->evaluate($node['right'], $record)),
            'cmp' => $this->applyComparison((string) $node['op'], $this->evaluate($node['left'], $record), $this->evaluate($node['right'], $record)),
            'fn' => $this->applyFunction($node, $record),
            default => null,
        };
    }

    private function resolveIdentifier(string $name, int|string|null $record): ?float
    {
        if ($this->mode === self::MODE_PREVIEW) {
            return $this->sampleValues[$name] ?? null;
        }

        if (isset($this->fieldIds[$name])) {
            return $record === null
                ? $this->sumField($name)               // bare reference → period SUM
                : ($this->valuesByRecord[$record][$name] ?? null);
        }

        if (isset($this->calcByName[$name])) {
            return $this->evaluateCalc($this->calcByName[$name]); // calc → its period value
        }

        throw new UnknownFormulaReference($name);
    }

    /**
     * Sum a field's values across the period's records (null-skipping); null if it has none.
     */
    private function sumField(string $name): ?float
    {
        $sum = null;
        foreach ($this->recordIds as $recordId) {
            $value = $this->valuesByRecord[$recordId][$name] ?? null;
            if ($value !== null) {
                $sum = ($sum ?? 0.0) + $value;
            }
        }

        return $sum;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function applyFunction(array $node, int|string|null $record): ?float
    {
        $function = FormulaFunction::from((string) $node['name']);

        if ($function === FormulaFunction::If) {
            $condition = $this->evaluate($node['args'][0], $record);
            if ($condition === null) {
                return null;
            }

            return $this->evaluate($node['args'][$condition != 0.0 ? 1 : 2], $record);
        }

        return $this->aggregate($function, $node['args'][0]);
    }

    /**
     * Fold an aggregate over the period's records (preview: a single pseudo-record). The inner
     * expression is evaluated per record; nulls are skipped.
     *
     * @param  array<string, mixed>  $argument
     */
    private function aggregate(FormulaFunction $function, array $argument): ?float
    {
        $records = $this->mode === self::MODE_PREVIEW ? [0] : $this->recordIds;

        $values = [];
        foreach ($records as $record) {
            $value = $this->evaluate($argument, $record);
            if ($value !== null) {
                $values[] = $value;
            }
        }

        if ($function === FormulaFunction::Count) {
            return (float) count($values);
        }

        if ($values === []) {
            return null;
        }

        return match ($function) {
            FormulaFunction::Sum => array_sum($values),
            FormulaFunction::Avg => array_sum($values) / count($values),
            FormulaFunction::Min => min($values),
            FormulaFunction::Max => max($values),
            default => null,
        };
    }

    private function applyUnary(string $op, ?float $operand): ?float
    {
        if ($operand === null) {
            return null;
        }

        return $op === '-' ? -$operand : $operand;
    }

    private function applyBinary(string $op, ?float $left, ?float $right): ?float
    {
        if ($left === null || $right === null) {
            return null;
        }

        if ($op === '/' && $right === 0.0) {
            $this->sawDivByZero = true;

            return null;
        }

        $result = match ($op) {
            '+' => $left + $right,
            '-' => $left - $right,
            '*' => $left * $right,
            '/' => $left / $right,
            '^' => $left ** $right,
            default => null,
        };

        // Guard non-finite results (e.g. 0 ** -1) the same way as division by zero.
        if ($result !== null && ! is_finite($result)) {
            $this->sawDivByZero = true;

            return null;
        }

        return $result;
    }

    private function applyComparison(string $op, ?float $left, ?float $right): ?float
    {
        if ($left === null || $right === null) {
            return null;
        }

        $result = match ($op) {
            '>' => $left > $right,
            '<' => $left < $right,
            '>=' => $left >= $right,
            '<=' => $left <= $right,
            '==' => $left === $right,
            '!=' => $left !== $right,
            default => false,
        };

        return $result ? 1.0 : 0.0;
    }

    private function toFloat(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }
        if (is_bool($value)) {
            return $value ? 1.0 : 0.0;
        }

        return is_numeric($value) ? (float) $value : null;
    }

    private function logDivByZero(string $context): void
    {
        if ($this->sawDivByZero) {
            Log::warning('Formula division by zero produced a null result.', ['context' => $context]);
        }
    }
}
