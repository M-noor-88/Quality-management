<?php

declare(strict_types=1);

namespace App\Modules\Formula\Actions;

use App\Modules\Formula\Models\CalculatedField;
use Illuminate\Support\Facades\DB;

/**
 * Hard-deletes a calculated field. First collects the other calculated fields that depend on it
 * (so the caller can warn the user that those formulas will break) — then deletes. The delete
 * cascades both its own dependency rows and the inbound edges pointing at it (ERD §7); the
 * dependents' stored expressions still name it, so they fail at evaluation (UnknownFormulaReference)
 * until re-authored. Audited via LogsActivity.
 */
final class DeleteCalculatedFieldAction
{
    /**
     * @return list<array{id: int, name: string}> the dependents that referenced this formula
     */
    public function execute(CalculatedField $calc): array
    {
        return DB::transaction(function () use ($calc): array {
            $dependents = DB::table('formula_dependencies as fd')
                ->join('calculated_fields as c', 'c.id', '=', 'fd.calculated_field_id')
                ->where('fd.depends_on_calculated_field_id', $calc->id)
                ->where('c.id', '!=', $calc->id)
                ->distinct()
                ->get(['c.id', 'c.name'])
                ->map(static fn ($row): array => ['id' => (int) $row->id, 'name' => (string) $row->name])
                ->all();

            $calc->delete();

            return $dependents;
        });
    }
}
