<?php

declare(strict_types=1);

namespace App\Modules\Forms\Http\Resources;

use App\Modules\Evidence\Support\EvidenceData;
use App\Modules\Forms\Models\FieldValue;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Unwraps the `{ "v": <scalar> }` envelope into the flat shape the data-entry history consumes,
 * keyed by the field's technical_name so the client can match it to a field. Any attached
 * (live) evidence is serialized alongside, each with a fresh signed download URL.
 *
 * @mixin FieldValue
 */
final class FieldValueResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'fieldId' => $this->field_id,
            'technicalName' => $this->whenLoaded('field', fn (): ?string => $this->field?->technical_name),
            'value' => $this->scalar(),
            'numericValue' => $this->numeric_value === null ? null : (float) $this->numeric_value,
            'evidence' => $this->relationLoaded('evidence')
                ? $this->evidence->map(static fn ($file): array => EvidenceData::one($file))->values()->all()
                : [],
        ];
    }
}
