<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Native PostgreSQL enums created INSIDE each tenant schema — ERD §3. They resolve
 * under the tenant's search_path. Tenant tables that use them arrive in later sprints.
 * Guarded so a partial re-run cannot fail.
 *
 * @var array<string, list<string>>
 */
return new class extends Migration
{
    private const ENUMS = [
        'role_slug' => ['admin', 'manager', 'auditor', 'contributor', 'viewer'],
        'user_status' => ['active', 'suspended'],
        'field_type' => ['number', 'percentage', 'text', 'date', 'dropdown', 'boolean', 'file'],
        'output_type' => ['number', 'percentage', 'currency'],
        'chart_type' => ['kpi', 'line', 'bar', 'pie', 'table'],
        'aggregation_type' => ['sum', 'count', 'avg', 'min', 'max'],
        'time_filter' => ['all_time', 'monthly', 'quarterly', 'yearly'],
        'scope_type' => ['activity', 'process', 'department', 'management_system', 'company'],
        'record_status' => ['draft', 'submitted'],
        'activity_status' => ['open', 'closed'],
        'ms_status' => ['active', 'archived'],
        'finding_severity' => ['major', 'minor', 'info'],
        'finding_status' => ['open', 'in_progress', 'pending_verification', 'closed', 'reopened'],
        'action_status' => ['open', 'in_progress', 'implemented', 'verified', 'closed'],
        'task_status' => ['pending', 'in_progress', 'done'],
        'task_priority' => ['low', 'medium', 'high'],
        'dependency_type' => ['field', 'calculated_field'],
    ];

    public function up(): void
    {
        foreach (self::ENUMS as $name => $values) {
            $labels = implode(', ', array_map(static fn (string $value): string => "'{$value}'", $values));

            DB::statement(<<<SQL
                DO \$\$
                BEGIN
                    IF NOT EXISTS (
                        SELECT 1 FROM pg_type t
                        JOIN pg_namespace n ON n.oid = t.typnamespace
                        WHERE t.typname = '{$name}' AND n.nspname = current_schema()
                    ) THEN
                        CREATE TYPE {$name} AS ENUM ({$labels});
                    END IF;
                END
                \$\$;
            SQL);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(array_keys(self::ENUMS)) as $name) {
            DB::statement("DROP TYPE IF EXISTS {$name}");
        }
    }
};
