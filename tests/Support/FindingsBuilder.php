<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Access\Models\User;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Findings\Actions\CreateCorrectiveActionAction;
use App\Modules\Findings\Actions\CreateFindingAction;
use App\Modules\Findings\Actions\ImplementCapaAction;
use App\Modules\Findings\Models\Finding;
use App\Modules\Structure\Actions\CreateManagementSystemAction;

/**
 * Builds the management-system + department + finding slice used by the Findings tests. Every method
 * runs in the current tenant schema, so callers wrap them in `$tenant->run(...)`. Each `scope()`
 * uses distinct MS/department codes so a test can build several findings without UNIQUE clashes.
 */
final class FindingsBuilder
{
    /**
     * @return array{ms: int, dept: int}
     */
    public static function scope(string $msCode = 'ISO 9001', string $deptCode = 'QA'): array
    {
        $ms = app(CreateManagementSystemAction::class)->execute(['name' => "Quality {$msCode}", 'standard_code' => $msCode])->id;
        $dept = app(CreateDepartmentAction::class)->execute(['name' => "Dept {$deptCode}", 'code' => $deptCode])->id;

        return ['ms' => $ms, 'dept' => $dept];
    }

    /**
     * An `open` finding with a fresh MS + department, owned by + raised by the actor.
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function open(User $actor, array $overrides = []): Finding
    {
        $scope = self::scope($overrides['msCode'] ?? 'ISO 9001', $overrides['deptCode'] ?? 'QA');

        return app(CreateFindingAction::class)->execute([
            'title' => $overrides['title'] ?? 'NC-1',
            'severity' => $overrides['severity'] ?? 'major',
            'management_system_id' => $overrides['management_system_id'] ?? $scope['ms'],
            'department_id' => $overrides['department_id'] ?? $scope['dept'],
            'owner_id' => $actor->id,
        ], $actor);
    }

    /**
     * A finding moved to `pending_verification` (a CAPA added + implemented), optionally with
     * evidence attached.
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function pending(User $actor, bool $withEvidence, array $overrides = []): Finding
    {
        $finding = self::open($actor, $overrides);
        $capa = app(CreateCorrectiveActionAction::class)->execute($finding, ['owner_id' => $actor->id], $actor);
        app(ImplementCapaAction::class)->execute($capa);

        if ($withEvidence) {
            self::attachEvidence($finding->id, $actor->id);
        }

        return $finding->refresh();
    }

    /** Attach a live evidence row to a finding (no real file — the row is what the close check reads). */
    public static function attachEvidence(int $findingId, int $userId): EvidenceFile
    {
        return EvidenceFile::query()->create([
            'storage_path' => 'tenants/test/evidence/'.uniqid('', true).'.pdf',
            'original_name' => 'proof.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100,
            'uploaded_by' => $userId,
            'finding_id' => $findingId,
        ]);
    }
}
