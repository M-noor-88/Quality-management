<?php

declare(strict_types=1);

use App\Modules\Formula\Exceptions\UnknownFieldReference;
use App\Modules\Formula\Services\DependencyExtractor;
use App\Modules\Formula\Services\FormulaParser;

/*
| DependencyExtractor: resolve identifiers → typed dependencies, dedup, preserve order, and
| honor excludeFormulaId. Pure (name→id maps in, list out).
*/

function extractDeps(string $expression, array $fields, array $calcs, ?int $exclude = null): array
{
    return (new DependencyExtractor)->extract((new FormulaParser)->parse($expression), $fields, $calcs, $exclude);
}

$fields = ['closed' => 10, 'total' => 11];
$calcs = ['rate' => 20];

it('resolves field references', function () use ($fields, $calcs) {
    expect(extractDeps('closed/total', $fields, $calcs))->toBe([
        ['type' => 'field', 'id' => 10, 'name' => 'closed'],
        ['type' => 'field', 'id' => 11, 'name' => 'total'],
    ]);
});

it('resolves calculated-field references', function () use ($fields, $calcs) {
    expect(extractDeps('rate*2', $fields, $calcs))->toBe([
        ['type' => 'calculated_field', 'id' => 20, 'name' => 'rate'],
    ]);
});

it('deduplicates repeated references', function () use ($fields, $calcs) {
    expect(extractDeps('closed+closed', $fields, $calcs))->toBe([
        ['type' => 'field', 'id' => 10, 'name' => 'closed'],
    ]);
});

it('preserves order and walks function args and comparisons', function () use ($fields, $calcs) {
    expect(extractDeps('IF(closed>total, SUM(closed), rate)', $fields, $calcs))->toBe([
        ['type' => 'field', 'id' => 10, 'name' => 'closed'],
        ['type' => 'field', 'id' => 11, 'name' => 'total'],
        ['type' => 'calculated_field', 'id' => 20, 'name' => 'rate'],
    ]);
});

it('excludes the formula being edited so it cannot reference itself', function () use ($fields, $calcs) {
    expect(fn () => extractDeps('rate+1', $fields, $calcs, 20))->toThrow(UnknownFieldReference::class);
});

it('throws on an unknown identifier', function () use ($fields, $calcs) {
    expect(fn () => extractDeps('nope*2', $fields, $calcs))->toThrow(UnknownFieldReference::class);
});

it('ignores numeric-only expressions', function () use ($fields, $calcs) {
    expect(extractDeps('1+2*3', $fields, $calcs))->toBe([]);
});
