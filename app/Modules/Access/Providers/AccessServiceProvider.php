<?php

declare(strict_types=1);

namespace App\Modules\Access\Providers;

use App\Modules\Access\Models\Department;
use App\Modules\Access\Models\User;
use App\Modules\Access\Policies\DepartmentPolicy;
use App\Modules\Access\Policies\UserPolicy;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;

/**
 * Access module (tenant context): users, 5 fixed roles, department membership, RBAC
 * enforcement (Role + Department). The `rbac` middleware alias is registered in
 * bootstrap/app.php; admin-only management policies are registered here.
 */
class AccessServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Department::class, DepartmentPolicy::class);

        // Routes are unnamed (registered per domain), so build the reset URL by path.
        ResetPassword::createUrlUsing(
            fn (User $user, string $token): string => url(
                '/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset())
            )
        );
    }
}
