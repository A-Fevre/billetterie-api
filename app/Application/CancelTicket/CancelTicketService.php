<?php

namespace App\Application\CancelTicket;

use App\Application\Events\TicketCancelled;
use App\Domain\Ticket\TicketRepositoryInterface;
use App\Domain\Ticket\TicketStatus;
use RuntimeException;

class CancelTicketService
{
    public function __construct(private TicketRepositoryInterface $ticketRepository) {}

    public function execute(int $ticketId, int $userId): void
    {
        $ticket = $this->ticketRepository->findById($ticketId);

        if ($ticket === null) {
            throw new RuntimeException('Ticket not found.');
        }

        if ($ticket->user_id !== $userId) {
            throw new RuntimeException('Unauthorized.');
        }

        if (! $ticket->isCancellable()) {
            throw new RuntimeException('Ticket cannot be cancelled.');
        }

        $ticket->status = TicketStatus::CANCELLED;
        $this->ticketRepository->save($ticket);

        event(new TicketCancelled($ticket));
    }
}
