<?php

namespace App\Domain\Ticket;

enum TicketType: string
{
    case STANDARD   = 'standard';
    case EARLY_BIRD = 'early_bird';
    case VIP        = 'vip';
}
