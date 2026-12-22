<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Native PostgreSQL enums for consultant consultation (Sprint 17, ERD §3) created INSIDE each
 * tenant schema. `comment_author_kind` distinguishes an internal org user from a central
 * consultant on a finding thread (the consultant lives in another schema, so the author is
 * cached, not FK'd). `note_status` is the org-level consultation note lifecycle. Guarded so a
 * partial re-run (or `tenants:migrate` over a mixed estate) cannot fail.
 *
 * @var array<string, list<string>>
 */
return new class extends Migration
{
    private const ENUMS = [
        'comment_author_kind' => ['org_user', 'consultant'],
        'note_status' => ['open', 'acknowledged'],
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
