<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Models\User;
use App\Modules\Findings\Models\Finding;
use Tests\Support\FindingsBuilder;

/*
| AC-5 — findings are confined to a tenant's schema. Two tenants each raise a finding; neither schema
| sees the other's. Isolation is structural (the tenant search_path).
*/

it('isolates findings between tenants', function () {
    $acmeAdmin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => FindingsBuilder::open($acmeAdmin, ['title' => 'Acme NC']));

    $other = $this->provision('Other Co', 'other');
    expect($other->run(fn (): int => Finding::query()->count()))->toBe(0);

    $otherAdminId = (int) $other->run(fn (): int => app(CreateUserAction::class)->execute(
        'Other Admin', 'admin@other.test', 'password',
        (int) Role::query()->where('slug', 'admin')->value('id'), [],
    )->id);
    $other->run(function () use ($otherAdminId): void {
        FindingsBuilder::open(User::query()->findOrFail($otherAdminId), ['title' => 'Other NC']);
    });

    // Each schema sees exactly its own finding; neither sees the other's.
    expect($this->tenant->run(fn (): int => Finding::query()->count()))->toBe(1);
    expect($this->tenant->run(fn (): int => Finding::query()->where('title', 'Other NC')->count()))->toBe(0);
    expect($other->run(fn (): int => Finding::query()->count()))->toBe(1);
    expect($other->run(fn (): int => Finding::query()->where('title', 'Acme NC')->count()))->toBe(0);
});
