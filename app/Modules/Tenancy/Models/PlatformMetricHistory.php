<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A daily snapshot of a tenant's rollups (Sprint 15) — the time series behind `platform_metrics`,
 * used for the platform dashboard's trend charts + per-org sparklines. One row per tenant per day
 * (UNIQUE tenant_id + captured_on), written by RefreshPlatformMetricsJob. Pinned to the central
 * connection.
 *
 * @property string $tenant_id
 * @property Carbon $captured_on
 * @property int $users_count
 * @property int $findings_open
 * @property int $findings_closed
 */
class PlatformMetricHistory extends Model
{
    public $timestamps = false;

    protected $connection = 'pgsql';

    protected $table = 'platform_metrics_history';

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'captured_on', 'users_count', 'active_users_30d', 'dashboards_count',
        'findings_open', 'findings_closed', 'findings_overdue', 'storage_bytes', 'setup_completed',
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
            'captured_on' => 'date',
            'users_count' => 'integer',
            'active_users_30d' => 'integer',
            'dashboards_count' => 'integer',
            'findings_open' => 'integer',
            'findings_closed' => 'integer',
            'findings_overdue' => 'integer',
            'storage_bytes' => 'integer',
            'setup_completed' => 'boolean',
        ];
    }
}
