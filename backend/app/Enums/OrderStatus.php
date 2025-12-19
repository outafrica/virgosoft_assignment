<?php

namespace App\Enums;

enum OrderStatus: string
{
    case OPEN = 'open';
    case FILLED = 'filled';
    case CANCELLED = 'cancelled';
}
