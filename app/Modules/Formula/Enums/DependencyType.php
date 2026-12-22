<?php

declare(strict_types=1);

namespace App\Modules\Formula\Enums;

/**
 * What a formula dependency points at (native `dependency_type` enum, ERD §3). A dependency
 * resolves an identifier to either a raw input `field` or another `calculated_field`. Only
 * `CalculatedField` edges form the graph the CycleDetector walks; `Field` edges are leaves.
 */
enum DependencyType: string
{
    case Field = 'field';
    case CalculatedField = 'calculated_field';
}
