<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates adding a widget to a dashboard. Authorization (admin/manager) is enforced in the
 * controller via DashboardPolicy::manage; the widget must exist in the tenant schema.
 */
final class AddDashboardWidgetRequest extends FormRequest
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
            'widget_id' => ['required', 'integer', 'exists:widgets,id'],
        ];
    }
}
