<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Enums\PlatformRole;
use App\Modules\Tenancy\Enums\TenantStatus;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Standard;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The three figures shown on the Console sign-in screen: active organizations, active
 * standards in the catalog, active consultants. They mirror exactly what the Console
 * manages — its three super-admin nav destinations — so the strip states something true
 * about the platform rather than decorating the page.
 *
 * `/login` is unauthenticated and unthrottled, so this is cached for an hour: the page
 * costs zero queries on all but the first hit of the window. Figures this coarse do not
 * need to be live.
 *
 * It also degrades instead of failing. Production runs `CACHE_STORE=redis`; if Redis (or
 * the database) is unavailable this returns zeros and the caller hides the strip. A
 * decorative element must never be able to lock staff out of the console — and the test
 * suite runs the `array` store, so a cache outage would otherwise never be caught there.
 *
 * @phpstan-type LoginStats array{organizations: int, standards: int, consultants: int}
 */
final class ConsoleLoginStats
{
    private const CACHE_KEY = 'platform.login_stats';

    private const TTL_SECONDS = 3600;

    /** @return LoginStats */
    public static function get(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, self::TTL_SECONDS, static fn (): array => [
                'organizations' => Tenant::query()
                    ->where('status', TenantStatus::Active->value)
                    ->count(),
                'standards' => Standard::query()
                    ->where('is_active', true)
                    ->count(),
                'consultants' => PlatformUser::query()
                    ->where('role', PlatformRole::Consultant->value)
                    ->where('is_active', true)
                    ->count(),
            ]);
        } catch (Throwable $e) {
            report($e);

            return ['organizations' => 0, 'standards' => 0, 'consultants' => 0];
        }
    }

    /** Drop the cached figures — call after creating/suspending an org or a consultant. */
    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
