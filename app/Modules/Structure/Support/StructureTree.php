<?php

declare(strict_types=1);

namespace App\Modules\Structure\Support;

use App\Modules\Access\Models\Department;
use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Models\ManagementSystem;
use App\Modules\Structure\Models\Process;
use App\Modules\Tenancy\Models\Standard;

/**
 * Builds the full structure tree as flat, camelCased prop arrays — shared by the standalone
 * Settings/Structure page and Wizard Step 2 so both render from one shape. Flat (not nested)
 * so the client can re-group by the active IMS dimension without extra round-trips.
 */
final class StructureTree
{
    /**
     * @return array<string, mixed>
     */
    public static function build(): array
    {
        return [
            'managementSystems' => ManagementSystem::query()
                ->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn (ManagementSystem $ms): array => [
                    'id' => $ms->id,
                    'name' => $ms->name,
                    'standardCode' => $ms->standard_code,
                    'description' => $ms->description,
                    'status' => $ms->status->value,
                    'sortOrder' => $ms->sort_order,
                ])->values(),

            'departments' => Department::query()
                ->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'code'])
                ->map(fn (Department $d): array => [
                    'id' => $d->id,
                    'name' => $d->name,
                    'code' => $d->code,
                ])->values(),

            'processes' => Process::query()
                ->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (Process $p): array => [
                    'id' => $p->id,
                    'managementSystemId' => $p->management_system_id,
                    'departmentId' => $p->department_id,
                    'name' => $p->name,
                    'code' => $p->code,
                    'sortOrder' => $p->sort_order,
                ])->values(),

            'activities' => Activity::query()
                ->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (Activity $a): array => [
                    'id' => $a->id,
                    'processId' => $a->process_id,
                    'name' => $a->name,
                    'code' => $a->code,
                    'status' => $a->status->value,
                    'sortOrder' => $a->sort_order,
                ])->values(),

            // The central standards catalog (Sprint 17 follow-up) — the org picks its management
            // systems' standards from here instead of typing free text. Read from the central
            // connection (the Standard model is pinned to it), so this resolves inside the tenant.
            'standards' => Standard::activeNames(),
        ];
    }
}
