<?php

declare(strict_types=1);

namespace App\Modules\Forms\Support;

/**
 * A typed filter set for an activity's record history — date range, the contributor who entered it,
 * and an optional status (R-8 — no magic strings threaded through queries). Mirrors the Reports
 * ReportFilters DTO: built once from the request query (data-entry screen + the consultant records
 * browser), handed to RecordData::forActivity, and echoed back to the page so the filter bar stays
 * in sync.
 */
final class RecordFilters
{
    public function __construct(
        public readonly ?string $from = null,
        public readonly ?string $to = null,
        public readonly ?int $createdById = null,
        public readonly ?string $status = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data  request data (snake_case keys)
     */
    public static function fromArray(array $data): self
    {
        return new self(
            from: self::nullableString($data['from'] ?? null),
            to: self::nullableString($data['to'] ?? null),
            createdById: self::nullableInt($data['created_by'] ?? null),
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
            'createdById' => $this->createdById,
            'status' => $this->status,
        ];
    }

    /** Whether any filter is active. */
    public function isActive(): bool
    {
        return $this->from !== null
            || $this->to !== null
            || $this->createdById !== null
            || $this->status !== null;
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
