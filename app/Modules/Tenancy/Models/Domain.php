<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use Stancl\Tenancy\Database\Models\Domain as BaseDomain;

/**
 * Subdomain → tenant routing record (central `domains`). For subdomain
 * identification, `domain` stores the leftmost label (e.g. `acme`) — ERD §4.2.
 */
class Domain extends BaseDomain {}
