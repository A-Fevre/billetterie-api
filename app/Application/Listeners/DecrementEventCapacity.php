<?php

namespace App\Application\Listeners;

use App\Application\Events\TicketPurchased;
use App\Domain\Event\EventRepositoryInterface;

class DecrementEventCapacity
{
    public function __construct(private EventRepositoryInterface $eventRepository) {}

    public function handle(TicketPurchased $event): void
    {
        $eventModel = $event->ticket->event;
        $eventModel->decrement('capacity_remaining');
        $this->eventRepository->save($eventModel);
    }
}
