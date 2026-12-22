<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Models;

use App\Modules\Analytics\Enums\ScopeType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A dashboard container for one scope (ERD §5.E). `scope_id` is polymorphic (no FK) — it points
 * at the entity matching `scope_type`, or is null for the company dashboard. The model lands now;
 * per-scope resolution + the layout builder are Sprint 10 (R-9).
 *
 * @property int $id
 * @property ScopeType $scope_type
 * @property int|null $scope_id
 * @property string $name
 * @property array<string, mixed> $settings
 */
class Dashboard extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'scope_type',
        'scope_id',
        'name',
        'settings',
    ];

    /**
     * @return HasMany<DashboardWidget, $this>
     */
    public function dashboardWidgets(): HasMany
    {
        return $this->hasMany(DashboardWidget::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope_type' => ScopeType::class,
            'settings' => 'array',
        ];
    }
}
