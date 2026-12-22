<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Forms\Actions\CreateFieldAction;
use App\Modules\Forms\Enums\FieldType;
use App\Modules\Forms\Models\Field;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;

/*
| AC-5 — a field defined in one tenant's schema is invisible to another tenant.
*/

it('isolates fields between tenants', function () {
    $this->tenant->run(function (): void {
        $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])->id;
        $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id;
        $process = app(CreateProcessAction::class)->execute([
            'management_system_id' => $ms, 'department_id' => $dept, 'name' => 'Audits', 'code' => 'PRC-1',
        ])->id;
        $activity = app(CreateActivityAction::class)->execute([
            'process_id' => $process, 'name' => 'Audit log', 'code' => 'ACT-1',
        ])->id;
        app(CreateFieldAction::class)->execute($activity, ['name' => 'Count', 'type' => FieldType::Number]);
    });

    expect($this->tenant->run(fn () => Field::query()->count()))->toBe(1);

    $other = $this->provision('Other Co', 'other');
    expect($other->run(fn () => Field::query()->count()))->toBe(0);
});
