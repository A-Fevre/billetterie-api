<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Ticket\TicketModel;
use App\Domain\Ticket\TicketRepositoryInterface;

class EloquentTicketRepository implements TicketRepositoryInterface
{
    public function findById(int $id): ?TicketModel
    {
        return TicketModel::with('event')->find($id);
    }

    public function findByUser(int $userId): array
    {
        return TicketModel::with('event')
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->get()
            ->all();
    }

    public function save(TicketModel $ticket): TicketModel
    {
        $ticket->save();

        return $ticket;
    }

    public function countConfirmedByEvent(int $eventId): int
    {
        return TicketModel::where('event_id', $eventId)
            ->where('status', 'confirmed')
            ->count();
    }
}
