<?php

declare(strict_types=1);

namespace App\Modules\SetupWizard\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The per-tenant settings singleton (ERD §5.A) — one row, `id = 1` (DB CHECK). Tracks the
 * Setup Wizard's progress and activation. Sprint 13 owns full orchestration; Sprint 4 only
 * needs `setup_current_step` persistence.
 *
 * @property int $setup_current_step
 * @property bool $setup_completed
 */
class Settings extends Model
{
    protected $table = 'settings';

    public $incrementing = false;

    protected $keyType = 'int';

    /** @var list<string> */
    protected $fillable = ['setup_current_step', 'setup_completed', 'activated_at', 'logo_path'];

    /** The singleton row (seeded at provisioning; created defensively if absent). */
    public static function singleton(): self
    {
        return static::query()->firstOrCreate(['id' => 1]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'setup_completed' => 'boolean',
            'activated_at' => 'datetime',
        ];
    }
}
