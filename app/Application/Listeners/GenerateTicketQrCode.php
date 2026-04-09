<?php

namespace App\Application\Listeners;

use App\Application\Events\TicketPurchased;
use App\Domain\Ticket\TicketRepositoryInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;

class GenerateTicketQrCode implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(private TicketRepositoryInterface $ticketRepository) {}

    public function handle(TicketPurchased $event): void
    {
        $ticket = $event->ticket;
        $ticket->qr_token = Str::uuid()->toString();
        $this->ticketRepository->save($ticket);
    }
}
