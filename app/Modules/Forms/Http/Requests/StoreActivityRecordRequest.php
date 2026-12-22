<?php

declare(strict_types=1);

namespace App\Modules\Forms\Http\Requests;

use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\Field;
use App\Modules\Forms\Services\FieldValidationBuilder;
use App\Modules\Structure\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Validates a data-entry submission (create or row-edit). The per-field rules are generated
 * from each field's stored config via FieldValidationBuilder — the same whitelist that produced
 * them — so a tampered payload can never inject rules or bypass a range. File / evidence fields
 * validate an evidence id that must exist in this tenant's schema.
 */
final class StoreActivityRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('record');

        if ($record instanceof ActivityRecord) {
            return Gate::allows('update', $record);
        }

        return Gate::allows('create', [ActivityRecord::class, $this->activity()]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $activity = $this->activity();
        $builder = new FieldValidationBuilder;

        $rules = ['period_date' => ['required', 'date']];

        $fields = Field::query()->where('activity_id', $activity->id)->get();

        foreach ($fields as $field) {
            $key = $field->technical_name;

            if ($field->type === FieldType::File) {
                $rules["evidence.{$key}"] = [
                    $field->is_required ? 'required' : 'nullable',
                    'integer',
                    Rule::exists('evidence_files', 'id'),
                ];

                continue;
            }

            $rules["values.{$key}"] = $builder->build($field);

            if ($field->requires_evidence) {
                $rules["evidence.{$key}"] = ['nullable', 'integer', Rule::exists('evidence_files', 'id')];
            }
        }

        return $rules;
    }

    /**
     * The activity being filled — from the route on create, or via the record on edit.
     */
    public function activity(): Activity
    {
        $activity = $this->route('activity');
        if ($activity instanceof Activity) {
            return $activity;
        }

        $record = $this->route('record');
        if ($record instanceof ActivityRecord) {
            return $record->activity()->firstOrFail();
        }

        abort(404);
    }
}
