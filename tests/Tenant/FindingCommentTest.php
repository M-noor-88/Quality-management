<?php

declare(strict_types=1);

use App\Modules\Access\Models\User;
use App\Modules\Findings\Actions\CreateFindingAction;
use App\Modules\Findings\Models\FindingComment;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Tests\Support\FindingsBuilder;

/*
| Sprint 17 — the org side of a finding thread. An org user with `edit` in the finding's department
| replies to the consultant (R-4, server-side); a user without `edit` is rejected. Replies are
| persisted in the tenant schema and surfaced on the finding detail payload.
*/

/**
 * Raise an admin-owned finding and return [findingId, departmentId].
 *
 * @return array{0: int, 1: int}
 */
function commentFinding(Tenant $tenant, User $admin): array
{
    return $tenant->run(function () use ($admin): array {
        $scope = FindingsBuilder::scope();
        $finding = app(CreateFindingAction::class)->execute([
            'title' => 'Calibration NC',
            'severity' => 'major',
            'management_system_id' => $scope['ms'],
            'department_id' => $scope['dept'],
            'owner_id' => $admin->id,
        ], $admin);

        return [$finding->id, $scope['dept']];
    });
}

it('lets an org user with edit reply on the thread', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$findingId, $dept] = commentFinding($this->tenant, $admin);
    $manager = $this->makeUser('manager', [$dept], 'manager@acme.test');

    $this->actingAsTenant($manager)
        ->post("http://acme.localhost/findings/{$findingId}/comments", ['body' => 'Acknowledged, working on it.'])
        ->assertRedirect();

    $comment = $this->tenant->run(fn () => FindingComment::query()->first());
    expect($comment)->not->toBeNull();
    expect($comment->author_kind->value)->toBe('org_user');
    expect($comment->author_name)->toBe($manager->name);
    expect($comment->body)->toBe('Acknowledged, working on it.');
});

it('forbids an org user without edit from replying (R-4)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$findingId, $dept] = commentFinding($this->tenant, $admin);
    $viewer = $this->makeUser('viewer', [$dept], 'viewer@acme.test');

    $this->actingAsTenant($viewer)
        ->post("http://acme.localhost/findings/{$findingId}/comments", ['body' => 'Hello'])
        ->assertForbidden();

    expect($this->tenant->run(fn (): int => DB::table('finding_comments')->count()))->toBe(0);
});

it('exposes the thread on the finding detail payload', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$findingId] = commentFinding($this->tenant, $admin);

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/findings/{$findingId}/comments", ['body' => 'First note'])
        ->assertRedirect();

    $this->actingAsTenant($admin)
        ->get("http://acme.localhost/findings/{$findingId}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('finding.comments.0.body', 'First note')
            ->where('finding.capabilities.comment', true));
});
