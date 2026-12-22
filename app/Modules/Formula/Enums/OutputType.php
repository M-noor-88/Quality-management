<?php

declare(strict_types=1);

namespace App\Modules\Formula\Enums;

/**
 * How a calculated field's result is presented (native `output_type` enum, ERD §3). It does
 * not change the math — only formatting downstream (Analytics): a percentage shows `%`, a
 * currency shows a money format. The engine always computes a plain number.
 */
enum OutputType: string
{
    case Number = 'number';
    case Percentage = 'percentage';
    case Currency = 'currency';
}
