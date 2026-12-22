<?php

declare(strict_types=1);

namespace App\Modules\Formula\Models;

use App\Modules\Formula\Enums\OutputType;
use App\Modules\Structure\Models\Activity;
use App\Shared\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A calculated field (KPI) on an activity (ERD §5.D). `expression` is the authored text;
 * `parsed_ast` is its serialized AST so evaluation never re-parses. `technical_name` is fixed
 * at creation (other formulas may reference it) and unique within the activity. Audited via
 * LogsActivity.
 *
 * @property int $id
 * @property int $activity_id
 * @property string $name
 * @property string $technical_name
 * @property string $expression
 * @property array<string, mixed> $parsed_ast
 * @property OutputType $output_type
 */
class CalculatedField extends Model
{
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = [
        'activity_id',
        'name',
        'technical_name',
        'expression',
        'parsed_ast',
        'output_type',
    ];

    /**
     * @return BelongsTo<Activity, $this>
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    /**
     * The input edges of this formula (one per referenced field or calculated field).
     *
     * @return HasMany<FormulaDependency, $this>
     */
    public function dependencies(): HasMany
    {
        return $this->hasMany(FormulaDependency::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parsed_ast' => 'array',
            'output_type' => OutputType::class,
        ];
    }
}
