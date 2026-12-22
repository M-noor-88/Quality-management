<?php

declare(strict_types=1);

namespace App\Modules\Formula\Providers;

use App\Modules\Formula\Models\CalculatedField;
use App\Modules\Formula\Policies\CalculatedFieldPolicy;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\Gate;

/**
 * Formula module (tenant context): parser, dependency extractor, cycle detector and evaluator
 * for calculated fields (Sprint 7). Calculated-field management is admin-only
 * (CalculatedFieldPolicy). HTTP routes live in routes/tenant.php so they get the tenancy stack.
 */
class FormulaServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Gate::policy(CalculatedField::class, CalculatedFieldPolicy::class);
    }
}
