<?php

declare(strict_types=1);

namespace App\Modules\Formula\Services;

use App\Modules\Forms\Models\Field;
use App\Modules\Forms\Services\TechnicalNameGenerator;
use App\Modules\Formula\Enums\DependencyType;
use App\Modules\Formula\Enums\OutputType;
use App\Modules\Formula\Exceptions\CircularFormulaReference;
use App\Modules\Formula\Exceptions\InvalidFormulaExpression;
use App\Modules\Formula\Exceptions\UnknownFieldReference;
use App\Modules\Formula\Models\CalculatedField;
use App\Modules\Formula\Models\FormulaDependency;
use App\Modules\Structure\Models\Activity;
use Illuminate\Support\Facades\DB;

/**
 * Coordinates the formula lifecycle (Arch §5.1 — a Service orchestrates Actions and opens
 * transactions). It glues the four engine pieces together: parse → extract dependencies →
 * reject cycles → persist the calculated field + its dependency rows atomically. It owns the
 * DB-facing concerns (name maps, existing edges, bulk inserts) so the engine services stay pure.
 */
final class FormulaService
{
    public function __construct(
        private readonly FormulaParser $parser,
        private readonly DependencyExtractor $extractor,
        private readonly CycleDetector $cycles,
        private readonly FormulaEvaluator $evaluator,
        private readonly TechnicalNameGenerator $names,
    ) {}

    /**
     * @param  array{name: string, expression: string, output_type?: string, technical_name?: string|null}  $input
     */
    public function create(Activity $activity, array $input): CalculatedField
    {
        return DB::transaction(function () use ($activity, $input): CalculatedField {
            $ast = $this->parser->parse($input['expression']);
            $dependencies = $this->resolveDependencies($activity->id, $ast, null);
            $this->guardCycles($activity->id, 0, $dependencies, null);

            $calc = CalculatedField::query()->create([
                'activity_id' => $activity->id,
                'name' => $input['name'],
                'technical_name' => $this->technicalName($activity->id, $input),
                'expression' => $input['expression'],
                'parsed_ast' => $ast,
                'output_type' => $this->outputType($input),
            ]);

            $this->persistDependencies($calc->id, $dependencies);

            return $calc;
        });
    }

    /**
     * `technical_name` is immutable (other formulas may reference it). Dependencies are replaced
     * wholesale.
     *
     * @param  array{name: string, expression: string, output_type?: string}  $input
     */
    public function update(CalculatedField $calc, array $input): CalculatedField
    {
        return DB::transaction(function () use ($calc, $input): CalculatedField {
            $ast = $this->parser->parse($input['expression']);
            $dependencies = $this->resolveDependencies($calc->activity_id, $ast, $calc->id);
            $this->guardCycles($calc->activity_id, $calc->id, $dependencies, $calc->id);

            $calc->update([
                'name' => $input['name'],
                'expression' => $input['expression'],
                'parsed_ast' => $ast,
                'output_type' => $this->outputType($input),
            ]);

            FormulaDependency::query()->where('calculated_field_id', $calc->id)->delete();
            $this->persistDependencies($calc->id, $dependencies);

            return $calc;
        });
    }

    /**
     * Live editor preview — never throws; engine errors become a structured `error` payload so
     * the Sprint-8 editor can render a friendly message (syntax / unknown reference / cycle path).
     *
     * @param  array<string, mixed>  $sampleValues
     * @return array{ok: bool, ast: array<string, mixed>|null, dependencies: list<array{type: string, id: int, name: string}>, result: float|null, error?: array<string, mixed>}
     */
    public function preview(Activity $activity, string $expression, array $sampleValues = [], ?int $excludeFormulaId = null): array
    {
        try {
            $ast = $this->parser->parse($expression);
            $dependencies = $this->resolveDependencies($activity->id, $ast, $excludeFormulaId);
            $this->guardCycles($activity->id, $excludeFormulaId ?? 0, $dependencies, $excludeFormulaId);

            return [
                'ok' => true,
                'ast' => $ast,
                'dependencies' => $dependencies,
                'result' => $this->evaluator->evaluateAst($ast, $sampleValues),
            ];
        } catch (InvalidFormulaExpression $e) {
            return $this->error('syntax', $e->getMessage());
        } catch (UnknownFieldReference $e) {
            return $this->error('unknown_reference', $e->getMessage(), ['reference' => $e->reference]);
        } catch (CircularFormulaReference $e) {
            return $this->error('cycle', $e->getMessage(), ['cyclePath' => $e->cyclePath]);
        }
    }

    /**
     * Parse-then-resolve the identifiers in an AST to typed dependencies.
     *
     * @param  array<string, mixed>  $ast
     * @return list<array{type: string, id: int, name: string}>
     */
    private function resolveDependencies(int $activityId, array $ast, ?int $excludeFormulaId): array
    {
        return $this->extractor->extract(
            $ast,
            $this->fieldMap($activityId),
            $this->calcMap($activityId),
            $excludeFormulaId,
        );
    }

    /**
     * Reject the save if its calc-field dependencies would close a cycle.
     *
     * @param  list<array{type: string, id: int, name: string}>  $dependencies
     */
    private function guardCycles(int $activityId, int $formulaId, array $dependencies, ?int $excludeFormulaId): void
    {
        $proposed = array_values(array_map(
            static fn (array $d): int => $d['id'],
            array_filter($dependencies, static fn (array $d): bool => $d['type'] === DependencyType::CalculatedField->value),
        ));

        $cycle = $this->cycles->detect($formulaId, $proposed, $this->existingEdges($activityId, $excludeFormulaId));

        if ($cycle !== null) {
            throw new CircularFormulaReference($cycle);
        }
    }

    /**
     * @param  list<array{type: string, id: int, name: string}>  $dependencies
     */
    private function persistDependencies(int $calcId, array $dependencies): void
    {
        if ($dependencies === []) {
            return;
        }

        $rows = array_map(static fn (array $d): array => [
            'calculated_field_id' => $calcId,
            'depends_on_field_id' => $d['type'] === DependencyType::Field->value ? $d['id'] : null,
            'depends_on_calculated_field_id' => $d['type'] === DependencyType::CalculatedField->value ? $d['id'] : null,
            'created_at' => now(),
        ], $dependencies);

        FormulaDependency::query()->insert($rows);
    }

    /**
     * @return array<string, int>
     */
    private function fieldMap(int $activityId): array
    {
        return Field::query()->where('activity_id', $activityId)
            ->pluck('id', 'technical_name')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function calcMap(int $activityId): array
    {
        return CalculatedField::query()->where('activity_id', $activityId)
            ->pluck('id', 'technical_name')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * The calc→calc edges of every OTHER formula in the activity (the one being saved is excluded;
     * its proposed edges are supplied separately).
     *
     * @return array<int, list<int>>
     */
    private function existingEdges(int $activityId, ?int $excludeFormulaId): array
    {
        $rows = DB::table('formula_dependencies as fd')
            ->join('calculated_fields as c', 'c.id', '=', 'fd.calculated_field_id')
            ->where('c.activity_id', $activityId)
            ->whereNotNull('fd.depends_on_calculated_field_id')
            ->when($excludeFormulaId !== null, fn ($q) => $q->where('fd.calculated_field_id', '!=', $excludeFormulaId))
            ->get(['fd.calculated_field_id as src', 'fd.depends_on_calculated_field_id as dst']);

        $edges = [];
        foreach ($rows as $row) {
            $edges[(int) $row->src][] = (int) $row->dst;
        }

        return $edges;
    }

    /**
     * Technical names already taken in the activity, across fields AND calculated fields, so a
     * generated name collides with neither (the DB cannot span the two tables).
     *
     * @return list<string>
     */
    private function existingTechnicalNames(int $activityId): array
    {
        return [
            ...Field::query()->where('activity_id', $activityId)->pluck('technical_name')->all(),
            ...CalculatedField::query()->where('activity_id', $activityId)->pluck('technical_name')->all(),
        ];
    }

    /**
     * The author's chosen `technical_name` when they supplied one (format + uniqueness already
     * checked by the request), otherwise one slugged from the display name and disambiguated.
     *
     * @param  array{name: string, technical_name?: string|null}  $input
     */
    private function technicalName(int $activityId, array $input): string
    {
        $chosen = trim((string) ($input['technical_name'] ?? ''));

        return $chosen !== ''
            ? $chosen
            : $this->names->generate($input['name'], $this->existingTechnicalNames($activityId));
    }

    /**
     * @param  array{output_type?: string}  $input
     */
    private function outputType(array $input): string
    {
        return (isset($input['output_type']) ? OutputType::from($input['output_type']) : OutputType::Number)->value;
    }

    /**
     * @return array{ok: false, ast: null, dependencies: list<never>, result: null, error: array<string, mixed>}
     */
    private function error(string $type, string $message, array $extra = []): array
    {
        return [
            'ok' => false,
            'ast' => null,
            'dependencies' => [],
            'result' => null,
            'error' => ['type' => $type, 'message' => $message, ...$extra],
        ];
    }
}
