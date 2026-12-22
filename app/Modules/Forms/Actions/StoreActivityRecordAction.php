<?php

declare(strict_types=1);

namespace App\Modules\Forms\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Evidence\Actions\ArchiveEvidenceAction;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Enums\RecordStatus;
use App\Modules\Forms\Events\ActivityRecordStored;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\Field;
use App\Modules\Forms\Models\FieldValue;
use App\Modules\Structure\Models\Activity;
use Illuminate\Support\Facades\DB;

/**
 * Saves (creates or updates) one activity record and its field values in a single transaction:
 *
 *  - each value is stored as the `{ "v": <scalar> }` envelope, keyed by field;
 *  - number/percentage scalars are mirrored into `numeric_value` for fast aggregation;
 *  - a field's `has_values` flag flips true on its first stored value, which locks its type (R19);
 *  - input keyed by an unknown technical_name is ignored (we only iterate the activity's fields);
 *  - clearing a value removes its row and archives any attached evidence (R13);
 *  - evidence ids carried by file / evidence fields are linked to the saved value.
 */
final class StoreActivityRecordAction
{
    public function __construct(private readonly ArchiveEvidenceAction $archive) {}

    /**
     * @param  array{period_date: string, values?: array<string, mixed>, evidence?: array<string, int|null>}  $data
     */
    public function execute(Activity $activity, array $data, User $actor, ?ActivityRecord $record = null): ActivityRecord
    {
        $saved = DB::transaction(function () use ($activity, $data, $actor, $record): ActivityRecord {
            $isNew = $record === null;

            $record ??= new ActivityRecord(['activity_id' => $activity->id, 'created_by' => $actor->id]);
            $record->period_date = $data['period_date'];
            $record->status = RecordStatus::Submitted;
            if (! $isNew) {
                $record->updated_by = $actor->id;
            }
            $record->save();

            /** @var array<string, mixed> $values */
            $values = $data['values'] ?? [];
            /** @var array<string, int|null> $evidence */
            $evidence = $data['evidence'] ?? [];

            $fields = Field::query()->where('activity_id', $activity->id)->get();

            foreach ($fields as $field) {
                $technical = $field->technical_name;
                $isFile = $field->type === FieldType::File;
                $evidenceId = isset($evidence[$technical]) ? (int) $evidence[$technical] : null;

                // For a file field the value IS its evidence; otherwise read the typed scalar.
                $scalar = $isFile ? $evidenceId : ($values[$technical] ?? null);

                $hasValue = $scalar !== null && $scalar !== '';
                $hasEvidence = $evidenceId !== null;

                if (! $hasValue && ! $hasEvidence) {
                    $this->clear($record, $field, $isNew);

                    continue;
                }

                $normalized = $this->normalize($field->type, $scalar);

                $fieldValue = FieldValue::query()->updateOrCreate(
                    ['activity_record_id' => $record->id, 'field_id' => $field->id],
                    [
                        'value' => ['v' => $normalized],
                        'numeric_value' => $field->type->isNumeric() && is_numeric($normalized) ? (float) $normalized : null,
                    ],
                );

                if (! $field->has_values) {
                    $field->update(['has_values' => true]);
                }

                if ($hasEvidence) {
                    $this->attachEvidence($evidenceId, $fieldValue);
                }
            }

            return $record->refresh();
        });

        // After commit so listeners (Analytics cache invalidation, Arch §12) see persisted data.
        ActivityRecordStored::dispatch($activity->id);

        return $saved;
    }

    /**
     * Coerce a scalar to the right JSON type for its field, regardless of transport (an HTML
     * form posts strings; Inertia posts JSON). This keeps the envelope well-typed
     * (`{"v":5}`, `{"v":true}`) and `numeric_value` accurate.
     */
    private function normalize(FieldType $type, mixed $scalar): mixed
    {
        return match ($type) {
            FieldType::Number, FieldType::Percentage => $scalar + 0,
            FieldType::Boolean => filter_var($scalar, FILTER_VALIDATE_BOOLEAN),
            FieldType::File => (int) $scalar,
            default => (string) $scalar,
        };
    }

    /**
     * Remove an existing value when a field is left empty on edit (archives its evidence first).
     */
    private function clear(ActivityRecord $record, Field $field, bool $isNew): void
    {
        if ($isNew) {
            return;
        }

        $existing = FieldValue::query()
            ->where('activity_record_id', $record->id)
            ->where('field_id', $field->id)
            ->first();

        if ($existing !== null) {
            $this->archive->forFieldValue($existing);
            $existing->delete();
        }
    }

    /**
     * Link the uploaded (orphan) evidence to this value, archiving any file it replaces.
     */
    private function attachEvidence(int $evidenceId, FieldValue $fieldValue): void
    {
        EvidenceFile::query()
            ->where('field_value_id', $fieldValue->id)
            ->where('id', '!=', $evidenceId)
            ->whereNull('archived_at')
            ->update(['archived_at' => now(), 'field_value_id' => null]);

        EvidenceFile::query()
            ->whereKey($evidenceId)
            ->update(['field_value_id' => $fieldValue->id, 'archived_at' => null]);
    }
}
