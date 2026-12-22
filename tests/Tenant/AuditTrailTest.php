<?php

declare(strict_types=1);

use App\Modules\Findings\Models\Finding;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\FindingsBuilder;

/*
| Sprint 12 — the tamper-proof audit trail. activity_log is append-only (R14, enforced at the DB so
| even the schema-owner connection can't mutate it); the log captures who/when/what (old → new); and
| the viewer is admin-only with subject filtering.
*/

it('blocks UPDATE and DELETE on activity_log at the database level (R14)', function () {
    // Creating a user writes at least one activity_log row.
    $this->makeUser('viewer', email: 'logged@acme.test');

    $this->tenant->run(function (): void {
        $id = DB::table('activity_log')->orderByDesc('id')->value('id');
        expect($id)->not->toBeNull();

        expect(fn () => DB::update('UPDATE activity_log SET description = ? WHERE id = ?', ['tampered', $id]))
            ->toThrow(QueryException::class);

        expect(fn () => DB::delete('DELETE FROM activity_log WHERE id = ?', [$id]))
            ->toThrow(QueryException::class);

        // The row is untouched.
        expect(DB::table('activity_log')->where('id', $id)->exists())->toBeTrue();
    });
});

it('captures who, when and what (old -> new)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $findingId = (int) $this->tenant->run(fn (): int => FindingsBuilder::pending($admin, withEvidence: true)->id);

    // The single-approver close updates the finding's status while the admin is authenticated.
    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/findings/{$findingId}/approve")
        ->assertRedirect()->assertSessionHasNoErrors();

    $this->tenant->run(function () use ($admin, $findingId): void {
        $activity = Activity::query()
            ->where('subject_type', Finding::class)
            ->where('subject_id', $findingId)
            ->where('event', 'updated')
            ->orderByDesc('id')
            ->firstOrFail();

        // Who + when.
        expect($activity->causer_id)->toBe($admin->id);
        expect($activity->created_at)->not->toBeNull();

        // What — the before/after diff on the status.
        $properties = $activity->properties;
        expect($properties->get('attributes')['status'])->toBe('closed');
        expect($properties->get('old')['status'])->toBe('pending_verification');
    });
});

it('restricts the audit viewer to admins', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $viewer = $this->makeUser('viewer', email: 'viewer@acme.test');

    $this->actingAsTenant($viewer)
        ->get('http://acme.localhost/settings/audit')
        ->assertForbidden();

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/settings/audit')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Settings/AuditLog/Index'));
});

it('filters the audit viewer by subject type', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => FindingsBuilder::open($admin));

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/settings/audit?subject_type='.urlencode(Finding::class))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Settings/AuditLog/Index')
            ->where('filters.subjectType', Finding::class)
            ->where('entries.0.subjectType', 'Finding'));
});
