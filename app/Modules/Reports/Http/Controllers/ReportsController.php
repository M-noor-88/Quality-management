<?php

declare(strict_types=1);

namespace App\Modules\Reports\Http\Controllers;

use App\Modules\Access\Models\Department;
use App\Modules\Access\Models\User;
use App\Modules\Reports\Enums\ExportFormat;
use App\Modules\Reports\Enums\ReportKey;
use App\Modules\Reports\Http\Requests\ReportFilterRequest;
use App\Modules\Reports\Services\ReportExportService;
use App\Modules\Reports\Support\ReportFactory;
use App\Modules\Reports\Support\ReportFilters;
use App\Modules\Structure\Models\ManagementSystem;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reports (Sprint 18, decision C2) — the fixed registers an ISO auditor expects, each filterable, with
 * branded PDF + Excel/CSV export. Read-only and **department-scoped** per viewer (the registers carry
 * the scope; this controller only assembles + downloads). Gated by `rbac:view_dashboard` at the route.
 * Exports are audited — data leaving the system is a sensitive action (R3.1).
 */
final class ReportsController
{
    public function __construct(
        private readonly ReportFactory $factory,
        private readonly ReportExportService $exporter,
    ) {}

    /** The register catalog — cards the user picks from (replaces the old placeholder). */
    public function index(): InertiaResponse
    {
        return Inertia::render('Reports/Index', [
            'reports' => array_map(static fn (ReportKey $key): array => [
                'key' => $key->value,
                'title' => $key->label(),
                'description' => $key->description(),
            ], ReportKey::cases()),
        ]);
    }

    /** A filtered register: the result table + the filter bar's options + the active filters. */
    public function show(ReportKey $report, ReportFilterRequest $request): InertiaResponse
    {
        $user = $request->user();
        $filters = $request->toFilters();
        $source = $this->factory->make($report, $user);

        return Inertia::render('Reports/Show', [
            'report' => [
                'key' => $report->value,
                'title' => $report->label(),
                'description' => $report->description(),
            ],
            'columns' => $source->columns(),
            'rows' => $source->rows($filters),
            'filters' => $filters->toArray(),
            'filterOptions' => $this->filterOptions($report, $user),
        ]);
    }

    /** Download the filtered register as a branded PDF or a streamed CSV (`?format=pdf|csv`). */
    public function export(ReportKey $report, ReportFilterRequest $request): Response
    {
        $format = ExportFormat::tryFrom((string) $request->validated('format'));
        abort_if($format === null, 404);

        $user = $request->user();
        $filters = $request->toFilters();
        $source = $this->factory->make($report, $user);
        $columns = $source->columns();
        $rows = $source->rows($filters);

        activity()
            ->causedBy($user)
            ->withProperties(['report' => $report->value, 'format' => $format->value, 'rows' => count($rows)])
            ->log('Report exported');

        return $format === ExportFormat::Pdf
            ? $this->exporter->pdf($report->label(), $columns, $rows, $this->filterSummary($report, $user, $filters))
            : $this->exporter->csv($report->label(), $columns, $rows);
    }

    /**
     * The filter bar's options — departments (scoped to the viewer for non-admins), management systems,
     * and the register's own status choices.
     *
     * @return array<string, mixed>
     */
    private function filterOptions(ReportKey $report, User $user): array
    {
        $departments = Department::query()->orderBy('name');
        if (! $user->isAdmin()) {
            $departments->whereIn('id', $user->departmentIds() ?: [0]);
        }

        $statuses = [];
        foreach ($report->statusOptions() as $value => $label) {
            $statuses[] = ['value' => $value, 'label' => $label];
        }

        return [
            'departments' => $departments->get(['id', 'name'])
                ->map(static fn (Department $d): array => ['id' => $d->id, 'name' => $d->name])->all(),
            'managementSystems' => ManagementSystem::query()->orderBy('name')->get(['id', 'name'])
                ->map(static fn (ManagementSystem $m): array => ['id' => $m->id, 'name' => $m->name])->all(),
            'statuses' => $statuses,
        ];
    }

    /**
     * Human-readable active filters for the branded PDF header (the report source only sees ids).
     *
     * @return list<string>
     */
    private function filterSummary(ReportKey $report, User $user, ReportFilters $filters): array
    {
        $summary = [];

        if ($filters->from !== null) {
            $summary[] = 'From: '.$filters->from;
        }
        if ($filters->to !== null) {
            $summary[] = 'To: '.$filters->to;
        }
        if ($filters->departmentId !== null) {
            $name = Department::query()->whereKey($filters->departmentId)->value('name');
            if ($name !== null) {
                $summary[] = 'Department: '.$name;
            }
        }
        if ($filters->managementSystemId !== null) {
            $name = ManagementSystem::query()->whereKey($filters->managementSystemId)->value('name');
            if ($name !== null) {
                $summary[] = 'Management system: '.$name;
            }
        }
        if ($filters->status !== null) {
            $summary[] = 'Status: '.($report->statusOptions()[$filters->status] ?? $filters->status);
        }

        return $summary;
    }
}
