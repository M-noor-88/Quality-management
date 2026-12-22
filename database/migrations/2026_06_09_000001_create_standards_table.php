<?php

declare(strict_types=1);

use App\Modules\Tenancy\Models\Standard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sprint 17 (follow-up) — central `standards`: the curated catalog of ISO standards the platform
 * super admin maintains. Onboarding (`tenants.primary_standard`) and each tenant's setup
 * (`management_systems.standard_code`) pick *from* this list instead of typing free text — which
 * killed typos like "IOS-9001:2015". Stored references stay plain strings (no cross-schema FK is
 * possible from a tenant anyway); the catalog is the single source for the dropdowns. Seeded with the
 * common standards; `is_active` hides one from new dropdowns without touching existing data.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE standards (
                id         bigint       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                name       varchar(100) NOT NULL UNIQUE,
                is_active  boolean      NOT NULL DEFAULT true,
                sort_order int          NOT NULL DEFAULT 0,
                created_at timestamptz  NULL,
                updated_at timestamptz  NULL
            )
        SQL);

        foreach (array_values(Standard::DEFAULTS) as $i => $name) {
            DB::table('standards')->insert([
                'name' => $name,
                'is_active' => true,
                'sort_order' => $i,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS standards');
    }
};
