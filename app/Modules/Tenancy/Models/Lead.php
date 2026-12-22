<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A contact enquiry from the public marketing site (the "Contact us" form). Pinned to the central
 * `pgsql` connection — a platform concern, never a tenant's. `handled_at` is null while the lead is
 * new; the super admin marks it handled after following up (in-app only, R-9 — no auto-reply).
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $company
 * @property string $message
 * @property Carbon|null $handled_at
 * @property int|null $handled_by
 */
class Lead extends Model
{
    protected $connection = 'pgsql';

    protected $table = 'leads';

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'company', 'message', 'handled_at', 'handled_by'];

    /** New (unhandled) leads — the inbox queue. */
    public function scopeNew(Builder $query): Builder
    {
        return $query->whereNull('handled_at');
    }

    /**
     * @return BelongsTo<PlatformUser, $this>
     */
    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'handled_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }
}
