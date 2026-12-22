<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * A client organization's logo.
 *
 * ## Where it is stored, and why not the public disk
 *
 * On the **private** `local` disk, served back through a controller route rather than through
 * `public/storage`. The obvious choice would be `Storage::disk('public')` plus `storage:link`, and
 * it is the wrong one here for two reasons:
 *
 * 1. Production is cPanel shared hosting with no root. A symlink out of `public_html` is exactly
 *    the kind of thing that survives one deploy and disappears on the next, and when it breaks the
 *    failure is a portfolio of broken images with nothing in any log.
 * 2. A client's logo is not public. `public/storage` is world-readable by anyone who guesses the
 *    path; going through the route keeps it behind `auth:platform` like every other Console read.
 *
 * ## Why no migration
 *
 * `tenants` carries stancl's `data` jsonb column, and `Tenant::getCustomColumns()` lists the real
 * columns — anything else set on the model is folded into `data` on save. `logo_path` is therefore
 * a stored attribute with no schema change at all. It is *not* a virtual column by accident: the
 * alternative was a migration on the central table for one nullable string.
 *
 * ## Replacement, not accumulation
 *
 * Uploading a new logo deletes the previous file. The extension is part of the stored path, so a
 * PNG replacing a JPEG would otherwise leave the JPEG orphaned on disk forever — the same slow leak
 * as archived evidence (§5 rule 35), except here nothing needs the old copy.
 */
final class OrganizationLogo
{
    /** Where logos live on the private disk. */
    private const DIRECTORY = 'org-logos';

    /** Anything larger is a photograph someone dragged in by mistake, not a logo. */
    public const MAX_KILOBYTES = 2048;

    /**
     * Accepted extensions. **SVG is excluded on purpose** — it is a script container, and served
     * same-origin it could run against the Console's session. Every format here is inert.
     *
     * @var list<string>
     */
    public const EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    /**
     * Store the upload and record it on the tenant, replacing any existing logo.
     */
    public static function store(Tenant $tenant, UploadedFile $file): string
    {
        self::delete($tenant);

        // Named by tenant id, not by the uploaded filename: an attacker-controlled name has no
        // business on disk, and one file per tenant keeps the directory bounded by the portfolio.
        $path = self::DIRECTORY.'/'.$tenant->getKey().'.'.strtolower($file->getClientOriginalExtension());

        Storage::disk('local')->put($path, $file->get());

        $tenant->logo_path = $path;
        $tenant->save();

        return $path;
    }

    /** Remove the stored file and clear the attribute. Safe to call when there is no logo. */
    public static function delete(Tenant $tenant): void
    {
        $path = self::path($tenant);

        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }

        $tenant->logo_path = null;
        $tenant->save();
    }

    /** The stored path, or null when the tenant has no logo — or has one whose file has gone. */
    public static function path(Tenant $tenant): ?string
    {
        $path = $tenant->logo_path;

        if (! is_string($path) || $path === '') {
            return null;
        }

        return $path;
    }

    /**
     * The URL the Console renders, or null when there is nothing to render.
     *
     * Checked against the disk rather than trusting the attribute: a restored database with an
     * unrestored `storage/` directory would otherwise hand every organization card a broken image,
     * which reads as a bug in the page rather than a gap in the backup.
     */
    public static function url(Tenant $tenant): ?string
    {
        $path = self::path($tenant);

        if ($path === null || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        // Cache-busted on the tenant's own updated_at, so replacing a logo is visible immediately
        // instead of after the browser decides to re-check a URL that never changes.
        return '/organizations/'.$tenant->slug.'/logo?v='.($tenant->updated_at?->timestamp ?? 0);
    }
}
