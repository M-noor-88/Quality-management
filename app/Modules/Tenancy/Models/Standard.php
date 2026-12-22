<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A standard in the central catalog (Sprint 17 follow-up) — e.g. "ISO 9001:2015". Pinned to the
 * central `pgsql` connection, so it reads the same from the Platform Console *and* from inside a
 * tenant's setup (the dropdowns both pick from here). Managed by the super admin; deactivating hides
 * it from new dropdowns while existing references (plain strings) keep working.
 *
 * @property int $id
 * @property string $name
 * @property bool $is_active
 * @property int $sort_order
 */
class Standard extends Model
{
    /**
     * The standards seeded on a fresh install — the single source for the migration seed and the
     * test baseline. The super admin curates the catalog from here onward.
     *
     * @var list<string>
     */
    public const DEFAULTS = [
        'ISO 9001:2015',    // Quality
        'ISO 14001:2015',   // Environmental
        'ISO 45001:2018',   // Occupational health & safety
        'ISO 27001:2022',   // Information security
        'ISO 22000:2018',   // Food safety
        'ISO 13485:2016',   // Medical devices
        'ISO 50001:2018',   // Energy management
    ];

    protected $connection = 'pgsql';

    protected $table = 'standards';

    /** @var list<string> */
    protected $fillable = ['name', 'is_active', 'sort_order'];

    /**
     * @param  Builder<Standard>  $query
     * @return Builder<Standard>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Standard>  $query
     * @return Builder<Standard>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * The active standard names, in display order — the source for every standard dropdown.
     *
     * @return list<string>
     */
    public static function activeNames(): array
    {
        return self::query()->active()->ordered()->pluck('name')->all();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
