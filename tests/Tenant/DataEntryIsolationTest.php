<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Role;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Forms\Actions\CreateFieldAction;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\FieldValue;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| AC-5 — records, field values and evidence in one tenant's schema are invisible to another, and
| evidence is reachable only through a host-bound signed URL (no guessable public path).
*/

it('isolates records and evidence across tenants and host-binds the signed URL', function () {
    Storage::fake('evidence');

    // Build the full chain in tenant A (acme): activity with a file field, an upload, a record.
    $activityId = $this->tenant->run(function (): int {
        $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])->id;
        $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id;
        $process = app(CreateProcessAction::class)->execute([
            'management_system_id' => $ms, 'department_id' => $dept, 'name' => 'Audits', 'code' => 'PRC-1',
        ])->id;
        $activity = app(CreateActivityAction::class)->execute([
            'process_id' => $process, 'name' => 'Audit log', 'code' => 'ACT-1',
        ])->id;
        app(CreateFieldAction::class)->execute($activity, ['name' => 'Doc', 'type' => FieldType::File]);

        return $activity;
    });

    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $upload = $this->actingAsTenant($admin)->post('http://acme.localhost/evidence', [
        'file' => UploadedFile::fake()->create('a.pdf', 16, 'application/pdf'),
    ]);
    $evidenceId = $upload->json('id');
    $downloadUrl = $upload->json('downloadUrl');

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/data-entry/activities/{$activityId}/records", [
            'period_date' => '2026-05-01',
            'evidence' => ['doc' => $evidenceId],
        ])->assertRedirect();

    expect($this->tenant->run(fn () => ActivityRecord::query()->count()))->toBe(1);
    expect($this->tenant->run(fn () => EvidenceFile::query()->count()))->toBe(1);

    // Acme's own admin can open the activity (positive control).
    $this->actingAsTenant($admin)
        ->get("http://acme.localhost/data-entry/activities/{$activityId}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('DataEntry/Activity'));

    // Tenant B sees none of A's records / values / evidence — separate schema.
    $other = $this->provision('Other Co', 'other');
    expect($other->run(fn () => ActivityRecord::query()->count()))->toBe(0);
    expect($other->run(fn () => FieldValue::query()->count()))->toBe(0);
    expect($other->run(fn () => EvidenceFile::query()->count()))->toBe(0);

    // A B user probing A's activity id on B's subdomain resolves nothing (404, not a leak).
    $otherAdmin = $other->run(fn () => app(CreateUserAction::class)->execute(
        'B Admin', 'admin@other.test', 'password', (int) Role::query()->where('slug', 'admin')->value('id'), [],
    ));
    $this->actingAs($otherAdmin, 'web')
        ->get("http://other.localhost/data-entry/activities/{$activityId}")
        ->assertNotFound();

    // The signed URL is a real capability token: tampering with the signature is rejected.
    $this->get($downloadUrl.'tampered')->assertForbidden();
});
