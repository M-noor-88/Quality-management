<?php

declare(strict_types=1);

use App\Modules\Structure\Actions\CreateManagementSystemAction;
use Illuminate\Support\Facades\DB;

/*
| Sprint 17 (follow-up) — the dashboard "Refresh" button recomputes the denormalized portfolio
| rollup on demand, so a staff member sees a client's edits immediately instead of waiting for the
| hourly job. (This is what fixes "I corrected the standard but the platform still shows the old one".)
*/

it('recomputes the portfolio rollup on demand from the dashboard', function () {
    $admin = $this->superAdmin();
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    // The client runs ISO 9001:2015 (a catalog standard).
    $tenant->run(fn () => app(CreateManagementSystemAction::class)->execute([
        'name' => 'Quality',
        'standard_code' => 'ISO 9001:2015',
    ]));

    // Simulate a stale rollup (the typo the user corrected, not yet rolled up).
    DB::table('platform_metrics')->updateOrInsert(
        ['tenant_id' => $tenant->id],
        ['standards_in_use' => json_encode(['IOS-9001:2015'])],
    );

    $this->actingAsPlatform($admin)
        ->post('http://localhost/dashboard/refresh-metrics')
        ->assertRedirect();

    expect(DB::table('platform_metrics')->where('tenant_id', $tenant->id)->value('standards_in_use'))
        ->toBe(json_encode(['ISO 9001:2015']));
});
