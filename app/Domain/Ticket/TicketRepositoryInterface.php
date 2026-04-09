<?php

namespace App\Domain\Ticket;

interface TicketRepositoryInterface
{
    public function findById(int $id): ?TicketModel;

    public function findByUser(int $userId): array;

    public function save(TicketModel $ticket): TicketModel;

    public function countConfirmedByEvent(int $eventId): int;
}
