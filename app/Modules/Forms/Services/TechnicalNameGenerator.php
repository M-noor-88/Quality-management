<?php

declare(strict_types=1);

namespace App\Modules\Forms\Services;

use Illuminate\Support\Str;

/**
 * Turns a human field name into a safe `technical_name` (`^[a-z][a-z0-9_]*$`, ≤100 chars)
 * usable as a formula identifier, and disambiguates against names already taken in the
 * activity (across fields + calculated_fields) by appending `_2`, `_3`, … .
 */
final class TechnicalNameGenerator
{
    /**
     * @param  list<string>  $existing  technical names already used in the activity
     */
    public function generate(string $name, array $existing): string
    {
        $base = $this->slugify($name);

        if (! in_array($base, $existing, true)) {
            return $base;
        }

        $suffix = 2;
        while (in_array($candidate = $this->withSuffix($base, $suffix), $existing, true)) {
            $suffix++;
        }

        return $candidate;
    }

    /** Slugify only (no disambiguation) — also used by the frontend preview, kept in sync. */
    public function slugify(string $name): string
    {
        // Str::snake preserves camelCase + space word boundaries; then strip anything else.
        $slug = strtolower(Str::snake(Str::ascii($name)));
        $slug = (string) preg_replace('/[^a-z0-9]+/', '_', $slug);
        $slug = trim((string) preg_replace('/_+/', '_', $slug), '_');

        if ($slug === '') {
            $slug = 'field';
        }
        if (ctype_digit($slug[0])) {
            $slug = 'f_'.$slug;
        }

        return substr($slug, 0, 100);
    }

    private function withSuffix(string $base, int $suffix): string
    {
        $tail = '_'.$suffix;

        return substr($base, 0, 100 - strlen($tail)).$tail;
    }
}
