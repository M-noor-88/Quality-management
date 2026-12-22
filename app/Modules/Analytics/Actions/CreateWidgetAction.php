<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Analytics\Models\Widget;
use Illuminate\Support\Facades\DB;

/**
 * Creates a widget and its one-or-more sources for the tenant. The source rules (≥1 source, each
 * exactly one input — R-3) are enforced here too, not just in the FormRequest, so the invariant
 * holds for any caller. `created_by` is the actor. Audited via LogsActivity on the model.
 */
final class CreateWidgetAction
{
    use EnsuresWidgetSource;

    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(array $input, User $actor): Widget
    {
        /** @var list<array<string, mixed>> $sources */
        $sources = $input['sources'] ?? [];
        $this->assertSourcesValid($sources);

        return DB::transaction(function () use ($input, $sources, $actor): Widget {
            $widget = Widget::query()->create([
                'name' => $input['name'],
                'chart_type' => $input['chart_type'],
                'aggregation' => $input['aggregation'] ?? null,
                'time_filter' => $input['time_filter'] ?? 'all_time',
                'config' => $input['config'] ?? [],
                'created_by' => $actor->id,
            ]);

            $this->syncSources($widget, $sources);

            return $widget;
        });
    }
}
