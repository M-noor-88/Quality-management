<?php

declare(strict_types=1);

use App\Modules\Reports\Services\ReportExportService;
use Spatie\Activitylog\Models\Activity as AuditActivity;
use Tests\Support\FindingsBuilder;

/*
| Reports & exports (Sprint 18) — the PDF/CSV download paths produce the right content type + a
| non-empty branded file, exports are audited (data leaving the system is sensitive — R3.1), and the
| format whitelist + branding hold.
*/

it('exports the findings register as a branded PDF', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => FindingsBuilder::open($admin, ['title' => 'Exported NC']));

    $response = $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/findings_register/export?format=pdf');

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
    expect($response->getContent())->toStartWith('%PDF'); // a real PDF stream
});

it('exports the findings register as a CSV that opens in Excel', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => FindingsBuilder::open($admin, ['title' => 'CSV NC']));

    $response = $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/findings_register/export?format=csv');

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');

    $body = $response->streamedContent();
    expect($body)->toContain('Title');   // the header row
    expect($body)->toContain('CSV NC');  // the data row
});

it('audits every export (R3.1)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => FindingsBuilder::open($admin, ['title' => 'Audited NC']));

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/findings_register/export?format=csv')
        ->assertOk();

    $logged = $this->tenant->run(fn (): ?AuditActivity => AuditActivity::query()
        ->where('description', 'Report exported')
        ->latest('id')
        ->first());

    expect($logged)->not->toBeNull();
    expect($logged->causer_id)->toBe($admin->id);
    expect($logged->properties['report'] ?? null)->toBe('findings_register');
    expect($logged->properties['format'] ?? null)->toBe('csv');
});

it('rejects an unsupported export format', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/findings_register/export?format=xlsx')
        ->assertSessionHasErrors('format');
});

it('404s an export with no format', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/findings_register/export')
        ->assertNotFound();
});

it('brands the PDF HTML with the org name, title and active filters', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $html = $this->tenant->run(function (): string {
        return app(ReportExportService::class)->html(
            'Findings Register',
            ['Title', 'Status'],
            [['NC-1', 'Open']],
            ['Status: Open'],
        );
    });

    expect($html)->toContain('Acme Manufacturing'); // the tenant org name (brand header)
    expect($html)->toContain('Findings Register');  // the report title
    expect($html)->toContain('Status: Open');       // the active-filter chip
    expect($html)->toContain('NC-1');               // a data cell
});
