<?php

namespace App\Domain\Ticket;

enum TicketStatus: string
{
    case PENDING   = 'pending';
    case CONFIRMED = 'confirmed';
    case CANCELLED = 'cancelled';
    case REFUNDED  = 'refunded';
}
