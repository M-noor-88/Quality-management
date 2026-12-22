<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use App\Modules\Analytics\Enums\ScopeType;
use App\Modules\Analytics\Models\Dashboard;
use Illuminate\Database\Eloquent\Model;

/**
 * Resolves the single dashboard for a scope (ERD §5.E). A dashboard is created lazily on first
 * view (find-or-create on (scope_type, scope_id)), named after its scope entity. `company` is the
 * only scope with a null scope_id — one company dashboard, enforced by a partial-unique index. For
 * a non-company scope the entity must exist in this tenant; a missing/invalid id 404s.
 */
final class DashboardResolver
{
    /**
     * Find or create the dashboard for the given scope. For a non-company scope the entity is
     * loaded first (so a bad id 404s) and its name seeds the dashboard name.
     */
    public function resolve(ScopeType $scopeType, ?int $scopeId): Dashboard
    {
        if (! $scopeType->requiresScopeId()) {
            // The singleton scopes (company, home) carry a null scope_id; each is partial-unique.
            return Dashboard::query()->firstOrCreate(
                ['scope_type' => $scopeType, 'scope_id' => null],
                ['name' => $scopeType->label()],
            );
        }

        $entity = $this->scopeEntity($scopeType, $scopeId);

        return Dashboard::query()->firstOrCreate(
            ['scope_type' => $scopeType, 'scope_id' => $entity->getKey()],
            ['name' => $this->entityName($entity)],
        );
    }

    /** The dashboard's display name for its scope (page header / switcher). */
    public function scopeName(ScopeType $scopeType, ?int $scopeId): string
    {
        return $scopeType->requiresScopeId()
            ? $this->entityName($this->scopeEntity($scopeType, $scopeId))
            : $scopeType->label();
    }

    /** Load the scope entity (404 if missing/invalid). */
    private function scopeEntity(ScopeType $scopeType, ?int $scopeId): Model
    {
        $modelClass = $scopeType->modelClass();

        abort_if($modelClass === null || $scopeId === null, 404);

        /** @var Model $model */
        $model = $modelClass::query()->findOrFail($scopeId);

        return $model;
    }

    private function entityName(Model $entity): string
    {
        return (string) ($entity->getAttribute('name') ?? 'Dashboard');
    }
}
