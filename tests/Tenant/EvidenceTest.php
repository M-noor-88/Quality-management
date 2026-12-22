<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Forms\Actions\CreateFieldAction;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Models\ActivityRecord;
use App\Modules\Forms\Models\FieldValue;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Evidence (ERD §5.G): private local disk, MIME/size validation, served ONLY via temporary
| signed routes, and archive-not-delete on owner removal (R13).
*/

/**
 * @return array{dept: int, activity: int}
 */
function evidenceSeed(Tenant $tenant): array
{
    return $tenant->run(function (): array {
        $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])->id;
        $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id;
        $process = app(CreateProcessAction::class)->execute([
            'management_system_id' => $ms, 'department_id' => $dept, 'name' => 'Audits', 'code' => 'PRC-1',
        ])->id;
        $activity = app(CreateActivityAction::class)->execute([
            'process_id' => $process, 'name' => 'Audit log', 'code' => 'ACT-1',
        ])->id;
        app(CreateFieldAction::class)->execute($activity, ['name' => 'Doc', 'type' => FieldType::File]);

        return ['dept' => $dept, 'activity' => $activity];
    });
}

it('uploads a file to a per-tenant prefix on the private disk', function () {
    Storage::fake('evidence');
    evidenceSeed($this->tenant);
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $response = $this->actingAsTenant($admin)
        ->post('http://acme.localhost/evidence', [
            'file' => UploadedFile::fake()->create('report.pdf', 64, 'application/pdf'),
        ]);

    $response->assertCreated()->assertJsonStructure(['id', 'originalName', 'mimeType', 'sizeBytes', 'downloadUrl']);

    $evidence = $this->tenant->run(fn () => EvidenceFile::query()->firstOrFail());
    expect($evidence->original_name)->toBe('report.pdf');
    expect($evidence->storage_path)->toContain('/evidence/')->toStartWith('tenants/');
    Storage::disk('evidence')->assertExists($evidence->storage_path);
});

it('rejects a disallowed file type', function () {
    Storage::fake('evidence');
    evidenceSeed($this->tenant);
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/evidence', [
            'file' => UploadedFile::fake()->create('script.exe', 8, 'application/octet-stream'),
        ])
        ->assertSessionHasErrors('file');

    expect($this->tenant->run(fn () => EvidenceFile::query()->count()))->toBe(0);
});

it('forbids uploading without the upload_evidence permission', function () {
    Storage::fake('evidence');
    $seed = evidenceSeed($this->tenant);
    $viewer = $this->makeUser('viewer', [$seed['dept']], 'v@acme.test');

    $this->actingAsTenant($viewer)
        ->post('http://acme.localhost/evidence', [
            'file' => UploadedFile::fake()->create('report.pdf', 16, 'application/pdf'),
        ])
        ->assertForbidden();
});

it('streams an evidence file only through a valid signed URL', function () {
    Storage::fake('evidence');
    evidenceSeed($this->tenant);
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $url = $this->actingAsTenant($admin)
        ->post('http://acme.localhost/evidence', [
            'file' => UploadedFile::fake()->create('report.pdf', 32, 'application/pdf'),
        ])
        ->json('downloadUrl');

    // The signed URL works.
    $this->get($url)->assertOk();

    // The same route without the signature is rejected.
    $id = $this->tenant->run(fn () => EvidenceFile::query()->value('id'));
    $this->get("http://acme.localhost/evidence/{$id}/download")->assertForbidden();
});

it('archives (does not delete) evidence when its record is deleted (R13)', function () {
    Storage::fake('evidence');
    $seed = evidenceSeed($this->tenant);
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $evidenceId = $this->actingAsTenant($admin)
        ->post('http://acme.localhost/evidence', [
            'file' => UploadedFile::fake()->create('proof.pdf', 32, 'application/pdf'),
        ])
        ->json('id');

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/data-entry/activities/{$seed['activity']}/records", [
            'period_date' => '2026-05-01',
            'evidence' => ['doc' => $evidenceId],
        ])->assertRedirect();

    // Linked to its field value, on disk.
    $linked = $this->tenant->run(fn () => EvidenceFile::query()->findOrFail($evidenceId));
    expect($linked->field_value_id)->not->toBeNull();
    expect($linked->archived_at)->toBeNull();
    $path = $linked->storage_path;
    Storage::disk('evidence')->assertExists($path);

    $recordId = $this->tenant->run(fn () => ActivityRecord::query()->value('id'));

    $this->actingAsTenant($admin)
        ->delete("http://acme.localhost/data-entry/records/{$recordId}")
        ->assertRedirect();

    // Record + its values are gone…
    expect($this->tenant->run(fn () => ActivityRecord::query()->count()))->toBe(0);
    expect($this->tenant->run(fn () => FieldValue::query()->count()))->toBe(0);

    // …but the evidence row survives, detached + archived, and the file is untouched.
    $archived = $this->tenant->run(fn () => EvidenceFile::query()->findOrFail($evidenceId));
    expect($archived->archived_at)->not->toBeNull();
    expect($archived->field_value_id)->toBeNull();
    Storage::disk('evidence')->assertExists($path);
});
