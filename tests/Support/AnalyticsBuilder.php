<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Analytics\Enums\ChartType;
use App\Modules\Analytics\Enums\TimeFilter;
use App\Modules\Analytics\Models\Widget;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Forms\Actions\CreateFieldAction;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Enums\RecordStatus;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\Field;
use App\Modules\Forms\Models\FieldValue;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Structure\Models\Activity;

/**
 * Builds the Structure → Forms → Analytics slice used by the widget/chart tests. Every method runs
 * in the current tenant schema, so callers wrap them in `$tenant->run(...)`.
 */
final class AnalyticsBuilder
{
    /**
     * An activity with two numeric fields (Closed, Total).
     *
     * @return array{activity: Activity, closed: Field, total: Field}
     */
    public static function numericActivity(): array
    {
        $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])->id;
        $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id;
        $process = app(CreateProcessAction::class)->execute([
            'management_system_id' => $ms, 'department_id' => $dept, 'name' => 'Audits', 'code' => 'PRC-1',
        ])->id;
        $activity = app(CreateActivityAction::class)->execute(['process_id' => $process, 'name' => 'Audit log', 'code' => 'ACT-1']);
        $closed = app(CreateFieldAction::class)->execute($activity->id, ['name' => 'Closed', 'type' => FieldType::Number]);
        $total = app(CreateFieldAction::class)->execute($activity->id, ['name' => 'Total', 'type' => FieldType::Number]);

        return ['activity' => $activity, 'closed' => $closed, 'total' => $total];
    }

    /**
     * A dropdown (categorical) field on an activity.
     *
     * @param  list<string>  $allowed
     */
    public static function dropdownField(int $activityId, string $name = 'Result', array $allowed = ['Pass', 'Fail']): Field
    {
        return app(CreateFieldAction::class)->execute($activityId, [
            'name' => $name,
            'type' => FieldType::Dropdown,
            'validation_rules' => ['allowed_values' => $allowed],
        ]);
    }

    /** A boolean (Yes/No) field on an activity. */
    public static function booleanField(int $activityId, string $name = 'Approved'): Field
    {
        return app(CreateFieldAction::class)->execute($activityId, ['name' => $name, 'type' => FieldType::Boolean]);
    }

    /** A field on an activity, optionally of a given type and/or requiring evidence (Feature B). */
    public static function field(int $activityId, string $name, FieldType $type, bool $requiresEvidence = false): Field
    {
        return app(CreateFieldAction::class)->execute($activityId, [
            'name' => $name,
            'type' => $type,
            'requires_evidence' => $requiresEvidence,
        ]);
    }

    /**
     * Attach a (fake) evidence file to a field value, mirroring what the data-entry save does — used
     * by the file/evidence Table-widget tests. No real file is written; the resolver only reads rows.
     */
    public static function attachEvidence(int $fieldValueId, int $userId, string $name = 'report.pdf'): EvidenceFile
    {
        return EvidenceFile::create([
            'storage_path' => 'tenants/acme/evidence/'.uniqid().'.pdf',
            'original_name' => $name,
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'uploaded_by' => $userId,
            'field_value_id' => $fieldValueId,
        ]);
    }

    /** The id of the stored value of a field on a record (to hang evidence off, in tests). */
    public static function fieldValueId(int $recordId, int $fieldId): int
    {
        return (int) FieldValue::query()
            ->where('activity_record_id', $recordId)
            ->where('field_id', $fieldId)
            ->value('id');
    }

    /**
     * Persist one record + its field values directly (no event). `$values` maps field id → scalar
     * (null skips the field); numeric scalars also fill numeric_value.
     *
     * @param  array<int, mixed>  $values
     */
    public static function record(int $activityId, int $userId, string $period, array $values): ActivityRecord
    {
        $record = ActivityRecord::create([
            'activity_id' => $activityId, 'period_date' => $period,
            'status' => RecordStatus::Submitted, 'created_by' => $userId,
        ]);

        foreach ($values as $fieldId => $value) {
            if ($value === null) {
                continue;
            }

            FieldValue::create([
                'activity_record_id' => $record->id,
                'field_id' => $fieldId,
                'value' => ['v' => $value],
                'numeric_value' => is_numeric($value) ? $value : null,
            ]);
        }

        return $record;
    }

    /**
     * A widget with sensible defaults. Pass `created_by` plus either a single source
     * (`source_field_id` / `source_calculated_field_id`) or a `sources` list of those shapes.
     *
     * @param  array<string, mixed>  $attrs
     */
    public static function widget(array $attrs): Widget
    {
        $widget = Widget::query()->create([
            'name' => $attrs['name'] ?? 'Widget '.uniqid(),
            'chart_type' => $attrs['chart_type'] ?? ChartType::Bar,
            'aggregation' => $attrs['aggregation'] ?? null,
            'time_filter' => $attrs['time_filter'] ?? TimeFilter::AllTime,
            'config' => $attrs['config'] ?? [],
            'created_by' => $attrs['created_by'],
        ]);

        $sources = $attrs['sources'] ?? self::singleSource($attrs);
        foreach (array_values($sources) as $index => $source) {
            $widget->sources()->create([
                'source_field_id' => $source['source_field_id'] ?? null,
                'source_calculated_field_id' => $source['source_calculated_field_id'] ?? null,
                'sort_order' => $index,
            ]);
        }

        return $widget->load('sources');
    }

    /**
     * @param  array<string, mixed>  $attrs
     * @return list<array<string, mixed>>
     */
    private static function singleSource(array $attrs): array
    {
        if (isset($attrs['source_field_id'])) {
            return [['source_field_id' => $attrs['source_field_id']]];
        }
        if (isset($attrs['source_calculated_field_id'])) {
            return [['source_calculated_field_id' => $attrs['source_calculated_field_id']]];
        }

        return [];
    }
}
