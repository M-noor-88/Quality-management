<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Enums\UserStatus;
use App\Modules\Access\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates a tenant user and assigns its department scope (transactional). The password is
 * hashed by the model cast; the create + department sync are audited via LogsActivity.
 *
 * @param  list<int>  $departmentIds
 */
final class CreateUserAction
{
    public function execute(
        string $name,
        string $email,
        string $password,
        int $roleId,
        array $departmentIds = [],
        UserStatus $status = UserStatus::Active,
    ): User {
        return DB::transaction(function () use ($name, $email, $password, $roleId, $departmentIds, $status): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role_id' => $roleId,
                'status' => $status,
            ]);

            $user->departments()->sync($departmentIds);

            return $user;
        });
    }
}
