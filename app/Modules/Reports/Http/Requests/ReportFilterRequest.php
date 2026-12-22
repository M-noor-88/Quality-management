<?php

declare(strict_types=1);

namespace App\Modules\Reports\Http\Requests;

use App\Modules\Reports\Enums\ExportFormat;
use App\Modules\Reports\Enums\ReportKey;
use App\Modules\Reports\Support\ReportFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the register filters (and, on export, the format). Access is already gated by the route's
 * `rbac:view_dashboard` middleware; department scoping is enforced inside each report, so this only
 * checks shape. The `status` whitelist is the active register's own options (resolved from the route
 * enum), so a status from a different register — or a bogus one — is rejected (R-8).
 */
final class ReportFilterRequest extends FormRequest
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
        $statuses = array_keys($this->reportKey()?->statusOptions() ?? []);

        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'management_system_id' => ['nullable', 'integer', Rule::exists('management_systems', 'id')],
            'status' => ['nullable', 'string', Rule::in($statuses)],
            'format' => ['sometimes', 'required', Rule::in(ExportFormat::values())],
        ];
    }

    public function toFilters(): ReportFilters
    {
        return ReportFilters::fromArray($this->validated());
    }

    /** The register being viewed/exported, resolved from the route's bound enum. */
    public function reportKey(): ?ReportKey
    {
        $param = $this->route('report');

        return $param instanceof ReportKey ? $param : ReportKey::tryFrom((string) $param);
    }
}
