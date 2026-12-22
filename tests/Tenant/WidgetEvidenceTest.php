<?php

declare(strict_types=1);

use App\Modules\Access\Models\Department;
use App\Modules\Analytics\Enums\ChartType;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Tenancy\Models\Tenant;
use Tests\Support\AnalyticsBuilder;

/*
| Feature B — a Table widget's file/evidence links (ChartDataResolver emits a stable
| `/analytics/widgets/{w}/evidence/{e}` href). WidgetEvidenceController confirms the widget actually
| references the evidence, then redirects to a fresh signed download URL. Gated by `view_dashboard`.
*/

/**
 * Seed a file-source Table widget with one uploaded file, returning the ids the route needs.
 *
 * @return array{dept: int, widget: int, evidence: int, activity: int}
 */
function widgetEvidenceSeed(Tenant $tenant, int $userId): array
{
    return $tenant->run(function () use ($userId): array {
        $a = AnalyticsBuilder::numericActivity();
        $doc = AnalyticsBuilder::field($a['activity']->id, 'Doc', FieldType::File);
        $record = AnalyticsBuilder::record($a['activity']->id, $userId, '2026-03-01', [$doc->id => 1]);
        $evidence = AnalyticsBuilder::attachEvidence(
            AnalyticsBuilder::fieldValueId($record->id, $doc->id),
            $userId,
            'march-report.pdf',
        );
        $widget = AnalyticsBuilder::widget([
            'chart_type' => ChartType::Table,
            'source_field_id' => $doc->id,
            'created_by' => $userId,
        ]);

        return [
            'dept' => (int) Department::query()->value('id'),
            'widget' => $widget->id,
            'evidence' => $evidence->id,
            'activity' => $a['activity']->id,
        ];
    });
}

it('redirects a widget evidence link to a fresh signed download URL', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $seed = widgetEvidenceSeed($this->tenant, (int) $admin->id);
    $viewer = $this->makeUser('viewer', [$seed['dept']], 'v@acme.test');

    $response = $this->actingAsTenant($viewer)
        ->get("http://acme.localhost/analytics/widgets/{$seed['widget']}/evidence/{$seed['evidence']}");

    $response->assertRedirect();
    expect($response->headers->get('Location'))
        ->toContain('/evidence/')
        ->toContain('signature=');
});

it('404s an evidence file the widget does not reference', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $seed = widgetEvidenceSeed($this->tenant, (int) $admin->id);
    $viewer = $this->makeUser('viewer', [$seed['dept']], 'v@acme.test');

    // A second file field + evidence NOT sourced by the widget → the widget must not vend it.
    $foreign = $this->tenant->run(function () use ($admin, $seed): int {
        $other = AnalyticsBuilder::field($seed['activity'], 'Other Doc', FieldType::File);
        $record = AnalyticsBuilder::record($seed['activity'], (int) $admin->id, '2026-03-02', [$other->id => 1]);

        return AnalyticsBuilder::attachEvidence(
            AnalyticsBuilder::fieldValueId($record->id, $other->id),
            (int) $admin->id,
            'foreign.pdf',
        )->id;
    });

    $this->actingAsTenant($viewer)
        ->get("http://acme.localhost/analytics/widgets/{$seed['widget']}/evidence/{$foreign}")
        ->assertNotFound();
});

it('forbids opening a widget evidence link without view_dashboard', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $seed = widgetEvidenceSeed($this->tenant, (int) $admin->id);
    // A contributor lacks view_dashboard (seed: view, add, edit_own, upload_evidence).
    $contributor = $this->makeUser('contributor', [$seed['dept']], 'c@acme.test');

    $this->actingAsTenant($contributor)
        ->get("http://acme.localhost/analytics/widgets/{$seed['widget']}/evidence/{$seed['evidence']}")
        ->assertForbidden();
});
