<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Enums;

/**
 * Platform-staff roles (central `platform_role` enum, ERD §3/§4.3).
 * `super_admin` manages the whole platform; `consultant` serves assigned tenants only.
 */
enum PlatformRole: string
{
    case SuperAdmin = 'super_admin';
    case Consultant = 'consultant';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Consultant => 'Consultant',
        };
    }
}
