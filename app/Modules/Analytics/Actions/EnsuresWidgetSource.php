<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Actions;

use App\Modules\Analytics\Exceptions\InvalidWidgetSource;
use App\Modules\Analytics\Models\Widget;

/**
 * Shared source handling for the create/update widget actions: validates that a widget has at
 * least one source and that each source binds exactly one input (a field OR a calculated field,
 * R-3), and (re)writes the `widget_sources` rows in order.
 */
trait EnsuresWidgetSource
{
    /**
     * @param  list<array<string, mixed>>  $sources
     */
    private function assertSourcesValid(array $sources): void
    {
        if ($sources === []) {
            throw InvalidWidgetSource::none();
        }

        foreach ($sources as $source) {
            $bound = array_filter(
                [$source['source_field_id'] ?? null, $source['source_calculated_field_id'] ?? null],
                static fn ($id): bool => $id !== null && $id !== '',
            );

            if (count($bound) !== 1) {
                throw InvalidWidgetSource::notExactlyOne();
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $sources
     */
    private function syncSources(Widget $widget, array $sources): void
    {
        $widget->sources()->createMany(
            array_map(static fn (array $source, int $index): array => [
                'source_field_id' => $source['source_field_id'] ?? null,
                'source_calculated_field_id' => $source['source_calculated_field_id'] ?? null,
                'sort_order' => $index,
            ], $sources, array_keys($sources)),
        );
    }
}
