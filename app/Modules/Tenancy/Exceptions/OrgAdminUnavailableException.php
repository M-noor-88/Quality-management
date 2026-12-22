<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Exceptions;

use RuntimeException;

/**
 * Raised when an org's admin password cannot be reset because the tenant has no
 * provisioned users yet (the tenant `users`/`roles` tables land in Sprint 3).
 */
final class OrgAdminUnavailableException extends RuntimeException {}
