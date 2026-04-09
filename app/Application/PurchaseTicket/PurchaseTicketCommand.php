<?php

namespace App\Application\PurchaseTicket;

readonly class PurchaseTicketCommand
{
    public function __construct(
        public int    $eventId,
        public int    $userId,
        public string $ticketType,
        public int    $quantity,
        public string $paymentIntentId,
    ) {}
}
