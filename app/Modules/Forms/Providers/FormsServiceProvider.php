<?php

declare(strict_types=1);

namespace App\Modules\Forms\Providers;

use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\Field;
use App\Modules\Forms\Policies\ActivityRecordPolicy;
use App\Modules\Forms\Policies\FieldPolicy;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\Gate;

/**
 * Forms module (tenant context): dynamic fields, activity records (JSONB envelope), dynamic
 * validation builder. Field management is admin-only (FieldPolicy); data entry is gated by
 * permission × department (ActivityRecordPolicy). HTTP routes live in routes/tenant.php so they
 * get the tenancy stack.
 */
class FormsServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Gate::policy(Field::class, FieldPolicy::class);
        Gate::policy(ActivityRecord::class, ActivityRecordPolicy::class);
    }
}
