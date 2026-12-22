<?php

declare(strict_types=1);

namespace App\Modules\Formula\Services;

use App\Modules\Formula\Enums\DependencyType;
use App\Modules\Formula\Exceptions\UnknownFieldReference;

/**
 * Walks an AST and resolves every identifier to the input it references — a field first, then a
 * calculated field (Arch §7.1). Returns a deduplicated, order-preserving list of dependencies;
 * an identifier that names neither is an authoring error (UnknownFieldReference).
 *
 * Pure: the activity's name→id maps are passed in (built from the DB by FormulaService), so the
 * extractor stays DB-less and trivially testable. `$excludeFormulaId` drops the formula being
 * edited from the calc candidates, so a formula cannot resolve to (and thus reference) itself.
 */
final class DependencyExtractor
{
    /**
     * @param  array<string, mixed>  $ast
     * @param  array<string, int>  $fieldsByName  technical_name → field id
     * @param  array<string, int>  $calcByName  technical_name → calculated_field id
     * @return list<array{type: string, id: int, name: string}>
     */
    public function extract(array $ast, array $fieldsByName, array $calcByName, ?int $excludeFormulaId = null): array
    {
        $resolved = [];
        $seen = [];

        foreach ($this->identifiers($ast) as $name) {
            $dependency = $this->resolve($name, $fieldsByName, $calcByName, $excludeFormulaId);

            $key = $dependency['type'].':'.$dependency['id'];
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $resolved[] = $dependency;
            }
        }

        return $resolved;
    }

    /**
     * @param  array<string, int>  $fieldsByName
     * @param  array<string, int>  $calcByName
     * @return array{type: string, id: int, name: string}
     */
    private function resolve(string $name, array $fieldsByName, array $calcByName, ?int $excludeFormulaId): array
    {
        if (isset($fieldsByName[$name])) {
            return ['type' => DependencyType::Field->value, 'id' => $fieldsByName[$name], 'name' => $name];
        }

        if (isset($calcByName[$name]) && $calcByName[$name] !== $excludeFormulaId) {
            return ['type' => DependencyType::CalculatedField->value, 'id' => $calcByName[$name], 'name' => $name];
        }

        throw new UnknownFieldReference($name);
    }

    /**
     * Every identifier name in the tree, in left-to-right order (function names are not
     * identifiers and are skipped).
     *
     * @param  array<string, mixed>  $node
     * @return list<string>
     */
    private function identifiers(array $node): array
    {
        return match ($node['type']) {
            'id' => [(string) $node['name']],
            'un' => $this->identifiers($node['operand']),
            'bin', 'cmp' => [...$this->identifiers($node['left']), ...$this->identifiers($node['right'])],
            'fn' => array_merge(...array_map($this->identifiers(...), $node['args'])),
            default => [], // num
        };
    }
}
