<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Models\User;
use App\Modules\Reports\Enums\ReportKey;
use App\Modules\Reports\Support\ReportFactory;
use App\Modules\Reports\Support\ReportFilters;
use Tests\Support\FindingsBuilder;

/*
| AC-5 — a register never reads another tenant. Two tenants each raise a finding; each tenant's
| Findings Register returns only its own row. Isolation is structural (the tenant search_path), so the
| same report class run in each schema sees only that schema's data.
*/

it('isolates the findings register between tenants', function () {
    $acmeAdmin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => FindingsBuilder::open($acmeAdmin, ['title' => 'Acme NC']));

    $other = $this->provision('Other Co', 'other');
    $otherAdminId = (int) $other->run(fn (): int => app(CreateUserAction::class)->execute(
        'Other Admin', 'admin@other.test', 'password',
        (int) Role::query()->where('slug', 'admin')->value('id'), [],
    )->id);
    $other->run(function () use ($otherAdminId): void {
        FindingsBuilder::open(User::query()->findOrFail($otherAdminId), ['title' => 'Other NC']);
    });

    // Each schema's register sees exactly its own finding, never the other's.
    $acmeRows = $this->tenant->run(function () use ($acmeAdmin): array {
        $report = app(ReportFactory::class)->make(ReportKey::FindingsRegister, $acmeAdmin->fresh());

        return $report->rows(new ReportFilters);
    });

    $otherRows = $other->run(function () use ($otherAdminId): array {
        $report = app(ReportFactory::class)->make(ReportKey::FindingsRegister, User::query()->findOrFail($otherAdminId));

        return $report->rows(new ReportFilters);
    });

    expect($acmeRows)->toHaveCount(1);
    expect($acmeRows[0][0])->toBe('Acme NC');
    expect($otherRows)->toHaveCount(1);
    expect($otherRows[0][0])->toBe('Other NC');
});
