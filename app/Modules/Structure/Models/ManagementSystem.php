<?php

declare(strict_types=1);

namespace App\Modules\Structure\Models;

use App\Modules\Structure\Enums\MsStatus;
use App\Shared\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A management system / standard the org runs (IMS — D8, ERD §5.B). Departments and users
 * are shared at the schema level; only the compliance tree (processes → activities) hangs
 * off a management system. Follows the tenancy-switched default connection.
 *
 * @property int $id
 * @property string $name
 * @property string $standard_code
 * @property MsStatus $status
 */
class ManagementSystem extends Model
{
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['name', 'standard_code', 'description', 'status', 'sort_order'];

    /**
     * @return HasMany<Process, $this>
     */
    public function processes(): HasMany
    {
        return $this->hasMany(Process::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => MsStatus::class];
    }
}
