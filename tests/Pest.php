<?php

declare(strict_types=1);

use Tests\PlatformTestCase;
use Tests\TenancyTestCase;
use Tests\TenantAppTestCase;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

// Unit tests boot the app (for Eloquent casts/container) but touch no database.
pest()->extend(TestCase::class)->in('Unit');

// Tenancy tests run on real PostgreSQL with per-test schema cleanup (separate suite).
pest()->extend(TenancyTestCase::class)->in('Tenancy');

// Platform Console tests reuse the tenancy base + clear the central platform tables.
pest()->extend(PlatformTestCase::class)->in('Platform');

// Tenant app tests provision a tenant and authenticate tenant users (web guard).
pest()->extend(TenantAppTestCase::class)->in('Tenant');
