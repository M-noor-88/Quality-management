<?php

declare(strict_types=1);

namespace App\Modules\Audit\Support;

use App\Modules\Access\Models\User;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

/**
 * Serializes spatie activity-log rows into the shape the audit viewer consumes: who (causer), when,
 * what (subject + event), and the before/after diff (old → new) pulled from `properties`. The trail
 * is append-only (R14), so this is strictly read.
 */
final class AuditData
{
    /**
     * @param  Collection<int, Activity>  $activities
     * @return array<string, mixed>
     */
    public static function forIndex(Collection $activities): array
    {
        return [
            'entries' => $activities->map(self::row(...))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(Activity $activity): array
    {
        /** @var User|null $causer */
        $causer = $activity->causer;

        return [
            'id' => $activity->id,
            'description' => $activity->description,
            'event' => $activity->event,
            'logName' => $activity->log_name,
            'subjectType' => $activity->subject_type !== null ? class_basename($activity->subject_type) : null,
            'subjectId' => $activity->subject_id,
            'causer' => $causer?->name,
            'at' => $activity->created_at?->toIso8601String(),
            'changes' => self::changes($activity),
        ];
    }

    /**
     * The field-level diff (old → new) recorded by LogsActivity (logOnlyDirty).
     *
     * @return list<array{field: string, old: string|null, new: string|null}>
     */
    private static function changes(Activity $activity): array
    {
        /** @var array<string, mixed> $attributes */
        $attributes = (array) $activity->properties->get('attributes', []);
        /** @var array<string, mixed> $old */
        $old = (array) $activity->properties->get('old', []);

        $fields = array_keys($attributes + $old);

        return array_map(static fn (string $field): array => [
            'field' => $field,
            'old' => array_key_exists($field, $old) ? self::display($old[$field]) : null,
            'new' => array_key_exists($field, $attributes) ? self::display($attributes[$field]) : null,
        ], $fields);
    }

    private static function display(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value)) {
            return (string) json_encode($value);
        }

        return (string) $value;
    }
}
