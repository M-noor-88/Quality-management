<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-tenant rollups for the platform dashboard (ERD §4.5). One row per tenant
 * (PK = tenant_id, no auto-increment id), refreshed by RefreshPlatformMetricsJob.
 *
 * @property string $tenant_id
 * @property int $users_count
 * @property int $dashboards_count
 * @property int $findings_open
 * @property int $findings_closed
 * @property int $findings_overdue
 * @property float $closure_rate
 * @property bool $setup_completed
 * @property array<int, string> $standards_in_use
 */
class PlatformMetric extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $connection = 'pgsql';

    protected $table = 'platform_metrics';

    protected $primaryKey = 'tenant_id';

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'users_count', 'active_users_30d', 'storage_bytes',
        'dashboards_count', 'standards_in_use', 'last_activity_at',
        'findings_open', 'findings_closed', 'findings_overdue', 'closure_rate',
        'setup_completed', 'refreshed_at',
    ];

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'standards_in_use' => 'array',
            'setup_completed' => 'boolean',
            'users_count' => 'integer',
            'dashboards_count' => 'integer',
            'findings_open' => 'integer',
            'findings_closed' => 'integer',
            'findings_overdue' => 'integer',
            'closure_rate' => 'float',
            'last_activity_at' => 'datetime',
            'refreshed_at' => 'datetime',
        ];
    }
}
