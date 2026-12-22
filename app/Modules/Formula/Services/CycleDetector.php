<?php

declare(strict_types=1);

namespace App\Modules\Formula\Services;

/**
 * Detects whether saving a formula would create a dependency cycle (AC-4) via three-color DFS
 * over the calculated-field dependency graph (Arch §7.1/§7.6).
 *
 * The graph is the existing calc→calc edges with the saved formula's *old* edges removed and
 * its *proposed* edges swapped in — so we test the graph as it would be after the save. Only
 * calc→calc edges matter; field dependencies are leaves and cannot close a cycle. The search
 * starts at the edited formula so a reported cycle reads from it outward.
 *
 * Colors: WHITE unvisited, GRAY on the current DFS stack, BLACK fully explored. Reaching a GRAY
 * node is a back-edge → cycle. Returns the cycle path (ids, start repeated at the end) or null.
 */
final class CycleDetector
{
    private const WHITE = 0;

    private const GRAY = 1;

    private const BLACK = 2;

    /** @var array<int, list<int>> */
    private array $adjacency = [];

    /** @var array<int, int> */
    private array $color = [];

    /** @var list<int> */
    private array $path = [];

    /**
     * @param  int  $formulaId  the formula being saved (0 for a brand-new, not-yet-persisted one)
     * @param  list<int>  $proposedCalcDepIds  calc-field ids this formula will depend on
     * @param  array<int, list<int>>  $existingEdges  calc id → its calc deps, for every OTHER formula
     * @return list<int>|null the cycle path, or null if the graph stays acyclic
     */
    public function detect(int $formulaId, array $proposedCalcDepIds, array $existingEdges): ?array
    {
        $this->adjacency = $existingEdges;
        if ($proposedCalcDepIds !== []) {
            $this->adjacency[$formulaId] = $proposedCalcDepIds;
        }

        $this->color = [];
        $this->path = [];

        // Visit the edited formula first so a newly-introduced cycle is reported from it.
        foreach ($this->nodes($formulaId) as $node) {
            if (($this->color[$node] ?? self::WHITE) === self::WHITE) {
                $cycle = $this->visit($node);
                if ($cycle !== null) {
                    return $cycle;
                }
            }
        }

        return null;
    }

    /**
     * @return list<int>|null
     */
    private function visit(int $node): ?array
    {
        $this->color[$node] = self::GRAY;
        $this->path[] = $node;

        foreach ($this->adjacency[$node] ?? [] as $neighbor) {
            $neighborColor = $this->color[$neighbor] ?? self::WHITE;

            if ($neighborColor === self::GRAY) {
                $start = (int) array_search($neighbor, $this->path, true);

                return [...array_slice($this->path, $start), $neighbor];
            }

            if ($neighborColor === self::WHITE) {
                $cycle = $this->visit($neighbor);
                if ($cycle !== null) {
                    return $cycle;
                }
            }
        }

        array_pop($this->path);
        $this->color[$node] = self::BLACK;

        return null;
    }

    /**
     * Every node in the graph, the edited formula first.
     *
     * @return list<int>
     */
    private function nodes(int $formulaId): array
    {
        $nodes = array_keys($this->adjacency);
        foreach ($this->adjacency as $targets) {
            $nodes = [...$nodes, ...$targets];
        }

        $unique = array_values(array_unique($nodes));

        // Reorder so $formulaId leads, if present.
        $rest = array_values(array_filter($unique, static fn (int $n): bool => $n !== $formulaId));

        return in_array($formulaId, $unique, true) ? [$formulaId, ...$rest] : $rest;
    }
}
