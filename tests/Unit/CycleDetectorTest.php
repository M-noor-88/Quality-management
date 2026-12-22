<?php

declare(strict_types=1);

use App\Modules\Formula\Services\CycleDetector;

/*
| CycleDetector: three-color DFS over the calc-field dependency graph with the saved formula's
| proposed edges swapped in (Arch §7.6 / AC-4). Cycle path = ids in order, start repeated at end.
*/

function detect(int $formulaId, array $proposed, array $existing): ?array
{
    return (new CycleDetector)->detect($formulaId, $proposed, $existing);
}

it('detects a self-reference', function () {
    expect(detect(1, [1], []))->toBe([1, 1]);
});

it('detects a two-node cycle', function () {
    // Saving formula 1 to depend on 2, while 2 already depends on 1.
    expect(detect(1, [2], [2 => [1]]))->toBe([1, 2, 1]);
});

it('detects a three-node cycle', function () {
    expect(detect(1, [2], [2 => [3], 3 => [1]]))->toBe([1, 2, 3, 1]);
});

it('detects a four-node cycle', function () {
    expect(detect(1, [2], [2 => [3], 3 => [4], 4 => [1]]))->toBe([1, 2, 3, 4, 1]);
});

it('passes an acyclic chain', function () {
    expect(detect(1, [2], [2 => [3], 3 => [4]]))->toBeNull();
});

it('passes when the new formula adds no cycle', function () {
    expect(detect(1, [2], []))->toBeNull();
});

it('finds a cycle in a disjoint component', function () {
    // Component A (1→2) is clean; component B (3→4→3) loops — still detected.
    expect(detect(1, [2], [3 => [4], 4 => [3]]))->toBe([3, 4, 3]);
});

it('passes disjoint acyclic components', function () {
    expect(detect(1, [2], [3 => [4]]))->toBeNull();
});

it('handles a brand-new formula (id 0)', function () {
    expect(detect(0, [2], [2 => [3], 3 => [4]]))->toBeNull(); // nothing references the new formula
    expect(detect(0, [0], []))->toBe([0, 0]);                 // defensive self-loop
});
