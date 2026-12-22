<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Updates a tenant user and (optionally) re-syncs its departments. Pass only the attributes
 * to change; an empty/absent `password` leaves the current one untouched.
 *
 * @param  array<string, mixed>  $attributes  validated name/email/role_id/status/password
 * @param  list<int>|null  $departmentIds  null = leave departments unchanged
 */
final class UpdateUserAction
{
    public function execute(User $user, array $attributes, ?array $departmentIds = null): User
    {
        return DB::transaction(function () use ($user, $attributes, $departmentIds): User {
            if (($attributes['password'] ?? '') === '') {
                unset($attributes['password']);
            }

            $user->fill($attributes)->save();

            if ($departmentIds !== null) {
                $user->departments()->sync($departmentIds);
            }

            return $user;
        });
    }
}
