<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Diagnostic endpoints for the isolation probe (AC-5). The `__tenant_probe` table
 * is created lazily in the current tenant's schema, so a write through one tenant's
 * subdomain can never be read through another's. Local/testing only (see routes/tenant.php).
 */
final class TenantController
{
    public function probeShow(): JsonResponse
    {
        $this->ensureProbeTable();

        return response()->json([
            'tenant' => tenant('id'),
            'values' => DB::table('__tenant_probe')->orderBy('value')->pluck('value')->all(),
        ]);
    }

    public function probeStore(Request $request): JsonResponse
    {
        $this->ensureProbeTable();

        DB::table('__tenant_probe')->insert([
            'value' => (string) $request->input('value', 'probe'),
        ]);

        return response()->json(['ok' => true]);
    }

    private function ensureProbeTable(): void
    {
        DB::statement('CREATE TABLE IF NOT EXISTS __tenant_probe (value text NOT NULL)');
    }
}
