<?php

namespace App\Application\Listeners;

use App\Application\Events\TicketPurchased;
use App\Domain\Event\EventModel;
use App\Domain\Event\EventRepositoryInterface;
use RuntimeException;

class DecrementEventCapacity
{
    public function __construct(private EventRepositoryInterface $eventRepository) {}

    public function handle(TicketPurchased $event): void
    {
        $eventModel = $event->ticket->event;

        if (! $eventModel instanceof EventModel) {
            throw new RuntimeException('Event not found for ticket.');
        }

        $eventModel->decrement('capacity_remaining');
        $this->eventRepository->save($eventModel);
    }
}
