<?php

declare(strict_types=1);

use App\Modules\Forms\Services\TechnicalNameGenerator;

/*
| TechnicalNameGenerator: slugify to a safe formula identifier + disambiguate.
*/

it('slugifies names into safe identifiers', function () {
    $gen = new TechnicalNameGenerator;

    expect($gen->slugify('Number of Audits'))->toBe('number_of_audits');
    expect($gen->slugify('Closure Rate (%)'))->toBe('closure_rate');
    expect($gen->slugify('123 leading'))->toBe('f_123_leading');
    expect($gen->slugify('!!!'))->toBe('field');
});

it('always produces a string matching the technical_name regex', function () {
    $gen = new TechnicalNameGenerator;

    foreach (['Number of Audits', 'Closure Rate (%)', 'مرحبا 9001', '123', '   ', 'a'] as $name) {
        expect($gen->slugify($name))->toMatch('/^[a-z][a-z0-9_]*$/');
    }
});

it('disambiguates against names already taken', function () {
    $gen = new TechnicalNameGenerator;

    expect($gen->generate('Audits', []))->toBe('audits');
    expect($gen->generate('Audits', ['audits']))->toBe('audits_2');
    expect($gen->generate('Audits', ['audits', 'audits_2']))->toBe('audits_3');
});
