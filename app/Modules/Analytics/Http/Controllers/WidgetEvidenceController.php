<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Http\Controllers;

use App\Modules\Analytics\Models\Widget;
use App\Modules\Evidence\Actions\SignedUrlAction;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Forms\Models\FieldValue;
use Illuminate\Http\RedirectResponse;

/**
 * Resolves a file/evidence link surfaced by a Table widget (Feature B) into a live download. The
 * table payload carries only stable evidence *ids* (never a signed URL — WidgetCache would outlive
 * it), so the click lands here: we confirm the evidence is actually referenced by one of the
 * widget's sources — which blocks enumerating arbitrary evidence — then mint a fresh short-lived
 * signed URL (the same one the data-entry history uses) and redirect to it. Gated by
 * `view_dashboard` on the route, so any dashboard viewer can open what a widget chose to surface;
 * the signed download route beyond it is the sole way evidence is ever streamed.
 */
final class WidgetEvidenceController
{
    public function show(Widget $widget, EvidenceFile $evidence, SignedUrlAction $signer): RedirectResponse
    {
        abort_unless($this->widgetReferences($widget, $evidence), 404);

        return redirect()->away($signer->execute($evidence));
    }

    /** True when the evidence hangs off a field value of one of the widget's field sources. */
    private function widgetReferences(Widget $widget, EvidenceFile $evidence): bool
    {
        if ($evidence->field_value_id === null || $evidence->isArchived()) {
            return false;
        }

        $fieldId = FieldValue::query()->whereKey($evidence->field_value_id)->value('field_id');

        return $fieldId !== null
            && $widget->sources()->where('source_field_id', $fieldId)->exists();
    }
}
