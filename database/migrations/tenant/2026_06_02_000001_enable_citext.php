<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// citext is a database-global extension; this is an idempotent no-op confirming it
// is available for tenant tables (e.g. users.email in Sprint 3, referenced as public.citext).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS citext');
    }

    public function down(): void
    {
        // The extension is shared across all schemas in the database; never dropped per tenant.
    }
};
