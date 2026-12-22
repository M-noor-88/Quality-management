<?php

declare(strict_types=1);

namespace App\Modules\Reports\Support;

/**
 * A typed filter set for a register (Sprint 18) — date range, department, management system and an
 * optional status (R-8 — no magic strings threaded through queries). Built once in the FormRequest
 * and handed to the report source; echoed back to the page so the filter bar stays in sync, and
 * summarized (with human labels supplied by the controller) on the branded PDF header.
 */
final class ReportFilters
{
    public function __construct(
        public readonly ?string $from = null,
        public readonly ?string $to = null,
        public readonly ?int $departmentId = null,
        public readonly ?int $managementSystemId = null,
        public readonly ?string $status = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated request data (snake_case keys)
     */
    public static function fromArray(array $data): self
    {
        return new self(
            from: self::nullableString($data['from'] ?? null),
            to: self::nullableString($data['to'] ?? null),
            departmentId: self::nullableInt($data['department_id'] ?? null),
            managementSystemId: self::nullableInt($data['management_system_id'] ?? null),
            status: self::nullableString($data['status'] ?? null),
        );
    }

    /**
     * camelCase echo for the Inertia page (the filter bar mirrors these).
     *
     * @return array<string, string|int|null>
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from,
            'to' => $this->to,
            'departmentId' => $this->departmentId,
            'managementSystemId' => $this->managementSystemId,
            'status' => $this->status,
        ];
    }

    /**
     * The query-string params that reproduce this filter set (drops nulls) — used to build the
     * export download link client-side, and reusable server-side.
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        return array_filter([
            'from' => $this->from,
            'to' => $this->to,
            'department_id' => $this->departmentId !== null ? (string) $this->departmentId : null,
            'management_system_id' => $this->managementSystemId !== null ? (string) $this->managementSystemId : null,
            'status' => $this->status,
        ], static fn (?string $v): bool => $v !== null && $v !== '');
    }

    private static function nullableString(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return ($value === null || $value === '') ? null : $value;
    }

    private static function nullableInt(mixed $value): ?int
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }
}
