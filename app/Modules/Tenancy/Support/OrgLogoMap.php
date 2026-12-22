<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Models\PlatformUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Every organization's logo URL, keyed by slug, shared with every Console response.
 *
 * ## Why a shared map instead of a field on each payload
 *
 * An organization is drawn in a dozen places — the index, the cards, the profile, the dashboard
 * health table, the onboarding pipeline, coverage gaps, the consultant's client list, the storage
 * and adoption panels on System health, a consultant's own scope list. Threading `logoUrl` through
 * every one of those means editing ten shapers, ten TypeScript interfaces and ten components, and
 * then remembering to do it again for the eleventh page somebody adds next month. The mark would be
 * missing in exactly the places nobody thought to check.
 *
 * A URL is derivable from the slug — `/organizations/{slug}/logo` — so the only facts the client
 * genuinely needs from the server are *which* organizations have one and a cache-buster. That is a
 * small map, so it is shared once and `OrgAvatar` resolves it. Any page that renders an
 * organization through `OrgAvatar` gets the logo with **no payload change at all**, which is what
 * makes "the logo appears wherever the organization appears" true by construction rather than by
 * vigilance.
 *
 * ## Scope
 *
 * Scoped exactly like every other Console read: a super admin gets the whole portfolio, a
 * consultant only their assigned clients. The map is keyed by slug, and a slug names a real client —
 * handing a consultant the slugs of organizations they do not serve would leak the firm's client
 * list, which is the same thing `CoverageData` and `PlatformAnalyticsData` guard.
 *
 * ## Cost
 *
 * One central query per request, returning only the rows that actually carry a logo — normally a
 * handful, and never more than the portfolio. `logo_path` lives in stancl's `data` jsonb (see
 * `OrganizationLogo`), so the filter happens in PostgreSQL rather than by loading every tenant.
 */
final class OrgLogoMap
{
    /**
     * @return array<string, string> slug => URL
     */
    public static function forUser(PlatformUser $user): array
    {
        $query = DB::connection('pgsql')
            ->table('tenants')
            ->select('slug', 'updated_at', DB::raw("data->>'logo_path' as logo_path"))
            // Only tenants that carry one. The common case early on is that nobody has uploaded a
            // logo yet, and then this returns nothing at all.
            ->whereRaw("data->>'logo_path' IS NOT NULL");

        if (! $user->isSuperAdmin()) {
            $query->whereIn('id', $user->assignedTenants()->select('tenants.id'));
        }

        $map = [];

        foreach ($query->get() as $row) {
            // The file is checked here as well as in `OrganizationLogo::url()`: a restored database
            // with an unrestored storage/ directory would otherwise hand every page a URL that
            // 404s, and a broken image reads as a bug in the page rather than a missing backup.
            if (! Storage::disk('local')->exists((string) $row->logo_path)) {
                continue;
            }

            // Cache-busted on the tenant's own updated_at so a replaced logo appears immediately
            // rather than whenever the browser decides to re-check a URL that never changes.
            $version = $row->updated_at === null ? '0' : (string) strtotime((string) $row->updated_at);

            $map[(string) $row->slug] = '/organizations/'.$row->slug.'/logo?v='.$version;
        }

        return $map;
    }
}
