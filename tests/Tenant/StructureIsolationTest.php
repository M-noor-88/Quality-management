<?php

declare(strict_types=1);

use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Models\ManagementSystem;

/*
| AC-5 — tenant isolation for the Structure module. A management system created in one
| tenant's schema is invisible to another tenant.
*/

it('isolates structure data between tenants', function () {
    $this->tenant->run(
        fn () => app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])
    );
    expect($this->tenant->run(fn () => ManagementSystem::query()->count()))->toBe(1);

    $other = $this->provision('Other Co', 'other');
    expect($other->run(fn () => ManagementSystem::query()->count()))->toBe(0);
});
