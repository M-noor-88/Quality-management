<?php

declare(strict_types=1);

namespace App\Modules\Forms\Support;

use App\Modules\Access\Models\User;
use App\Modules\Forms\Enums\RecordStatus;
use App\Modules\Forms\Http\Resources\FieldValueResource;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\FieldValue;
use Illuminate\Database\Eloquent\Builder;

/**
 * Serializes an activity's records (newest period first) into the camelCased shape the
 * DataEntry history table + row-editor consume. Each record carries its field values keyed by
 * technical_name, with the envelope unwrapped by FieldValueResource and evidence resolved.
 */
final class RecordData
{
    /**
     * The activity's records, optionally narrowed by the history filters (date range / contributor /
     * status). A null filter set is the previous unfiltered behavior (backward-compatible).
     *
     * @return list<array<string, mixed>>
     */
    public static function forActivity(int $activityId, ?RecordFilters $filters = null): array
    {
        $filters ??= new RecordFilters;

        return ActivityRecord::query()
            ->where('activity_id', $activityId)
            ->when($filters->from !== null, fn (Builder $q) => $q->whereDate('period_date', '>=', $filters->from))
            ->when($filters->to !== null, fn (Builder $q) => $q->whereDate('period_date', '<=', $filters->to))
            ->when($filters->createdById !== null, fn (Builder $q) => $q->where('created_by', $filters->createdById))
            ->when($filters->status !== null, fn (Builder $q) => $q->where('status', $filters->status))
            ->with(['fieldValues.field', 'fieldValues.evidence', 'creator:id,name'])
            ->orderByDesc('period_date')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (ActivityRecord $record): array => self::one($record))
            ->all();
    }

    /**
     * The filter inputs for an activity's history: the users who have actually entered records (so
     * the "By user" select only lists real contributors), plus the record statuses.
     *
     * @return array{users: list<array{id: int, name: string}>, statuses: list<array{value: string, label: string}>}
     */
    public static function filterOptions(int $activityId): array
    {
        $users = User::query()
            ->whereIn('id', ActivityRecord::query()->where('activity_id', $activityId)->select('created_by'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn (User $u): array => ['id' => $u->id, 'name' => $u->name])
            ->all();

        $statuses = array_map(
            static fn (RecordStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
            RecordStatus::cases(),
        );

        return ['users' => $users, 'statuses' => $statuses];
    }

    /**
     * @return array<string, mixed>
     */
    public static function one(ActivityRecord $record): array
    {
        $values = [];
        foreach ($record->fieldValues as $fieldValue) {
            /** @var FieldValue $fieldValue */
            $technical = $fieldValue->field?->technical_name;
            if ($technical !== null) {
                $values[$technical] = FieldValueResource::make($fieldValue)->resolve();
            }
        }

        return [
            'id' => $record->id,
            'activityId' => $record->activity_id,
            'periodDate' => $record->period_date?->toDateString(),
            'status' => $record->status->value,
            'createdBy' => $record->created_by,
            'createdByName' => $record->creator?->name,
            'createdAt' => $record->created_at?->toIso8601String(),
            'values' => $values,
        ];
    }
}
