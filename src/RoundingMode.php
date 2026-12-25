<?php

declare(strict_types=1);

namespace Alcedo\Money;

enum RoundingMode: string
{
    case HALF_UP = 'half_up';
    case HALF_DOWN = 'half_down';
    case HALF_EVEN = 'half_even';
    case CEILING = 'ceiling';
    case FLOOR = 'floor';
    case TRUNCATE = 'truncate';
}
