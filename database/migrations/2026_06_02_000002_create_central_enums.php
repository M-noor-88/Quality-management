<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Native PostgreSQL enums for the central schema — ERD §3. Guarded so a partial
// re-run cannot fail (PostgreSQL has no CREATE TYPE IF NOT EXISTS).
return new class extends Migration
{
    public function up(): void
    {
        $this->createEnum('tenant_status', ['active', 'suspended', 'archived']);
        $this->createEnum('platform_role', ['super_admin', 'consultant']);
    }

    public function down(): void
    {
        DB::statement('DROP TYPE IF EXISTS platform_role');
        DB::statement('DROP TYPE IF EXISTS tenant_status');
    }

    /**
     * @param  list<string>  $values
     */
    private function createEnum(string $name, array $values): void
    {
        $labels = implode(', ', array_map(static fn (string $value): string => "'{$value}'", $values));

        DB::statement(<<<SQL
            DO \$\$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = '{$name}') THEN
                    CREATE TYPE {$name} AS ENUM ({$labels});
                END IF;
            END
            \$\$;
        SQL);
    }
};
