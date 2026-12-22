<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Enums;

/**
 * Lifecycle state of a client organization (central `tenants.status`) — ERD §3,
 * Anchor §5.2. Only `Active` tenants may be accessed.
 */
enum TenantStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Archived = 'archived';
}
