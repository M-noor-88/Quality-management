<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a batch layout save: a list of {widget_id, x, y, w, h} tiles. Authorization
 * (admin/manager) is enforced in the controller via DashboardPolicy::manage. Coordinates are
 * non-negative; w/h are at least 1 (react-grid-layout never emits a zero-size tile). Tiles for
 * widgets not on this dashboard are ignored downstream, so a stale client can't write foreign rows.
 */
final class SaveLayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'layout' => ['present', 'array'],
            'layout.*.widget_id' => ['required', 'integer'],
            'layout.*.x' => ['required', 'integer', 'min:0'],
            'layout.*.y' => ['required', 'integer', 'min:0'],
            'layout.*.w' => ['required', 'integer', 'min:1'],
            'layout.*.h' => ['required', 'integer', 'min:1'],
        ];
    }
}
