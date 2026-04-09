<?php

namespace App\Application\PurchaseTicket;

use App\Application\Events\TicketPurchased;
use App\Domain\Event\EventRepositoryInterface;
use App\Domain\Pricing\PricingContext;
use App\Domain\Ticket\TicketModel;
use App\Domain\Ticket\TicketRepositoryInterface;
use App\Domain\Ticket\TicketStatus;
use App\Domain\Ticket\TicketType;
use Illuminate\Support\Str;
use RuntimeException;

class PurchaseTicketService
{
    public function __construct(
        private EventRepositoryInterface $eventRepository,
        private TicketRepositoryInterface $ticketRepository,
    ) {}

    public function execute(PurchaseTicketCommand $command): TicketModel
    {
        $event = $this->eventRepository->findAvailableById($command->eventId);

        if ($event === null) {
            throw new RuntimeException('Event not found or not available.');
        }

        if (! $event->hasCapacityFor($command->quantity)) {
            throw new RuntimeException('Not enough capacity remaining.');
        }

        $type    = TicketType::from($command->ticketType);
        $pricing = PricingContext::forTicketType($type);

        $ticket = new TicketModel([
            'user_id'           => $command->userId,
            'event_id'          => $event->id,
            'type'              => $type,
            'status'            => TicketStatus::PENDING,
            'price_cents'       => $pricing->calculate($event, $command->quantity),
            'currency'          => $event->currency,
            'payment_intent_id' => $command->paymentIntentId,
            'expires_at'        => now()->addMinutes(15),
        ]);

        $this->ticketRepository->save($ticket);

        event(new TicketPurchased($ticket));

        return $ticket;
    }
}
