<?php

declare(strict_types=1);

use App\Modules\Findings\Actions\AddConsultationNoteAction;
use App\Modules\Findings\Models\ConsultationNote;
use App\Modules\Findings\Models\Finding;
use App\Modules\Tenancy\Models\Tenant;

/*
| Sprint 17 — the org side of consultation notes. The page + acknowledge are admin/manager only
| (`rbac:close`); acknowledging stamps who/when. Notes are authored from the Console (seeded here).
*/

function seedNote(Tenant $tenant): int
{
    return (int) $tenant->run(
        fn () => app(AddConsultationNoteAction::class)
            ->execute(901, 'Sarah', 'Strengthen root-cause analysis', 'Use the 5 Whys consistently.')
            ->id,
    );
}

it('shows consultation notes to an admin', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    seedNote($this->tenant);

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/settings/consultation')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('notes.0.title', 'Strengthen root-cause analysis'));
});

it('lets an admin acknowledge a note (stamping who/when)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $noteId = seedNote($this->tenant);

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/settings/consultation/{$noteId}/acknowledge")
        ->assertRedirect();

    $note = $this->tenant->run(fn () => ConsultationNote::query()->find($noteId));
    expect($note->status->value)->toBe('acknowledged');
    expect($note->acknowledged_by)->toBe($admin->id);
    expect($note->acknowledged_at)->not->toBeNull();
});

it('lets a manager acknowledge but forbids an auditor (rbac:close)', function () {
    $manager = $this->makeUser('manager', email: 'manager@acme.test');
    $auditor = $this->makeUser('auditor', email: 'auditor@acme.test');
    $noteId = seedNote($this->tenant);

    // Auditor lacks `close` — no access to the page or the acknowledge action.
    $this->actingAsTenant($auditor)
        ->get('http://acme.localhost/settings/consultation')
        ->assertForbidden();

    $this->actingAsTenant($auditor)
        ->post("http://acme.localhost/settings/consultation/{$noteId}/acknowledge")
        ->assertForbidden();

    // Manager (has `close`) can acknowledge.
    $this->actingAsTenant($manager)
        ->post("http://acme.localhost/settings/consultation/{$noteId}/acknowledge")
        ->assertRedirect();

    expect($this->tenant->run(fn () => ConsultationNote::query()->find($noteId)->status->value))->toBe('acknowledged');
});

it('isolates consultation notes between tenants (AC-5)', function () {
    seedNote($this->tenant);
    $other = $this->provision('Other Co', 'other');

    expect($other->run(fn () => ConsultationNote::query()->count()))->toBe(0);
    expect($this->tenant->run(fn () => ConsultationNote::query()->count()))->toBe(1);

    // Sanity: the seeded note did not bleed into the findings table either.
    expect($this->tenant->run(fn () => Finding::query()->count()))->toBe(0);
});
