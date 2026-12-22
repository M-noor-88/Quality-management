<?php

declare(strict_types=1);

namespace App\Modules\Findings\Support;

use App\Modules\Findings\Enums\NoteStatus;
use App\Modules\Findings\Models\ConsultationNote;
use App\Modules\Structure\Models\ManagementSystem;
use Illuminate\Http\Request;

/**
 * Shapes the org-side Consultation page: the consultant's notes (filterable by standard + status)
 * plus the filter options. Read by the admin/manager who reviews and acknowledges them.
 */
final class ConsultationNotesData
{
    /**
     * @return array<string, mixed>
     */
    public static function forIndex(Request $request): array
    {
        $status = $request->string('status')->value();
        $managementSystemId = $request->integer('management_system_id');

        $notes = ConsultationNote::query()
            ->with(['managementSystem', 'acknowledgedBy'])
            ->when(
                in_array($status, ['open', 'acknowledged'], true),
                fn ($q) => $q->where('status', $status),
            )
            ->when($managementSystemId > 0, fn ($q) => $q->where('management_system_id', $managementSystemId))
            ->orderByDesc('id')
            ->get();

        return [
            'notes' => $notes->map(self::row(...))->all(),
            'filters' => [
                'status' => in_array($status, ['open', 'acknowledged'], true) ? $status : null,
                'managementSystemId' => $managementSystemId > 0 ? $managementSystemId : null,
            ],
            'standards' => ManagementSystem::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (ManagementSystem $m): array => ['id' => $m->id, 'name' => $m->name])
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(ConsultationNote $note): array
    {
        return [
            'id' => $note->id,
            'title' => $note->title,
            'body' => $note->body,
            'author' => $note->author_name,
            'managementSystem' => $note->managementSystem?->name,
            'status' => $note->status->value,
            'acknowledgedBy' => $note->acknowledgedBy?->name,
            'acknowledgedAt' => $note->acknowledged_at?->toIso8601String(),
            'createdAt' => $note->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function statuses(): array
    {
        return array_map(
            static fn (NoteStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
            NoteStatus::cases(),
        );
    }
}
