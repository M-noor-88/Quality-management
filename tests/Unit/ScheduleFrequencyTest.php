<?php

declare(strict_types=1);

use App\Modules\Structure\Enums\ScheduleFrequency;
use Illuminate\Support\Carbon;

/*
| ScheduleFrequency owns the calendar math behind activity schedules: the cycle window a due date
| belongs to (a data-entry record in it satisfies the cycle) and the next deadline. Pure — no DB.
*/

it('computes the monthly cycle window and next due date', function () {
    $due = Carbon::parse('2026-02-28');

    expect(ScheduleFrequency::Monthly->cycleStart($due)->toDateString())->toBe('2026-02-01');
    expect(ScheduleFrequency::Monthly->cycleEnd($due)->toDateString())->toBe('2026-02-28');
    expect(ScheduleFrequency::Monthly->advance($due)->toDateString())->toBe('2026-03-28');
});

it('advances month-end without overflowing (Jan 31 → Feb 28)', function () {
    expect(ScheduleFrequency::Monthly->advance(Carbon::parse('2026-01-31'))->toDateString())
        ->toBe('2026-02-28');
});

it('computes quarterly and yearly cycles', function () {
    $q2 = Carbon::parse('2026-05-10');

    expect(ScheduleFrequency::Quarterly->cycleStart($q2)->toDateString())->toBe('2026-04-01');
    expect(ScheduleFrequency::Quarterly->cycleEnd($q2)->toDateString())->toBe('2026-06-30');
    expect(ScheduleFrequency::Quarterly->advance($q2)->toDateString())->toBe('2026-08-10');

    expect(ScheduleFrequency::Yearly->cycleStart($q2)->toDateString())->toBe('2026-01-01');
    expect(ScheduleFrequency::Yearly->advance(Carbon::parse('2026-05-10'))->toDateString())->toBe('2027-05-10');
});

it('computes a 7-day weekly cycle that contains the due date', function () {
    $due = Carbon::parse('2026-02-25');
    $start = ScheduleFrequency::Weekly->cycleStart($due);
    $end = ScheduleFrequency::Weekly->cycleEnd($due);

    expect($start->lte($due))->toBeTrue();
    expect($end->gte($due))->toBeTrue();
    // A 7-day window: the end day is exactly 6 days after the start day.
    expect($end->toDateString())->toBe($start->copy()->addDays(6)->toDateString());
    expect(ScheduleFrequency::Weekly->advance($due)->toDateString())->toBe('2026-03-04');
});
