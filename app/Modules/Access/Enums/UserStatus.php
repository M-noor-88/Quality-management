<?php

declare(strict_types=1);

namespace App\Modules\Access\Enums;

/**
 * Tenant user account status (native `user_status` enum, ERD §3). Suspended users cannot
 * authenticate.
 */
enum UserStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
