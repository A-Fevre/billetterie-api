<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Event\EventModel;
use App\Domain\Event\EventRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class EloquentEventRepository implements EventRepositoryInterface
{
    public function findById(int $id): ?EventModel
    {
        return EventModel::find($id);
    }

    public function findAvailableById(int $id): ?EventModel
    {
        return EventModel::where('id', $id)
            ->where('is_published', true)
            ->where('date', '>', now())
            ->where('capacity_remaining', '>', 0)
            ->first();
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return EventModel::where('is_published', true)
            ->where('date', '>', now())
            ->orderBy('date')
            ->paginate($perPage);
    }

    public function save(EventModel $event): EventModel
    {
        $event->save();

        return $event;
    }

    public function delete(int $id): void
    {
        EventModel::destroy($id);
    }
}
