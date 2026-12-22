<?php

declare(strict_types=1);

namespace App\Modules\Audit\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Audit\Support\AuditData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Spatie\Activitylog\Models\Activity;

/**
 * The audit-log viewer (Settings → Audit Log) — admin-only, read-only. Shows the most recent events
 * (capped) with filters by user (causer) and subject type. The trail itself is append-only at the
 * database (R14); nothing here can mutate it.
 */
final class AuditLogController
{
    /** Most-recent cap — the viewer shows the latest N events (surfaced in the UI). */
    private const LIMIT = 100;

    public function index(Request $request): InertiaResponse
    {
        abort_unless($request->user()?->isAdmin() === true, 403);

        $causerId = $request->integer('causer_id') ?: null;
        $subjectType = trim((string) $request->query('subject_type')) ?: null;

        $query = Activity::query()->with('causer')->latest('id')->limit(self::LIMIT);

        if ($causerId !== null) {
            $query->where('causer_type', User::class)->where('causer_id', $causerId);
        }

        if ($subjectType !== null) {
            $query->where('subject_type', $subjectType);
        }

        return Inertia::render('Settings/AuditLog/Index', [
            ...AuditData::forIndex($query->get()),
            'filters' => [
                'causerId' => $causerId,
                'subjectType' => $subjectType,
            ],
            'limit' => self::LIMIT,
            'users' => User::query()->orderBy('name')->get(['id', 'name'])
                ->map(static fn (User $u): array => ['id' => $u->id, 'name' => $u->name])->all(),
            'subjectTypes' => $this->subjectTypes(),
        ]);
    }

    /**
     * The distinct subject types present in the log, full class → basename label, for the filter.
     *
     * @return list<array{value: string, label: string}>
     */
    private function subjectTypes(): array
    {
        return Activity::query()
            ->whereNotNull('subject_type')
            ->distinct()
            ->orderBy('subject_type')
            ->pluck('subject_type')
            ->map(static fn (string $type): array => ['value' => $type, 'label' => class_basename($type)])
            ->all();
    }
}
