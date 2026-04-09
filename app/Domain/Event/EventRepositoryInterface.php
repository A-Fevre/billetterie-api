<?php

namespace App\Domain\Event;

use Illuminate\Pagination\LengthAwarePaginator;

interface EventRepositoryInterface
{
    public function findById(int $id): ?EventModel;

    public function findAvailableById(int $id): ?EventModel;

    public function paginate(int $perPage = 15): LengthAwarePaginator;

    public function save(EventModel $event): EventModel;

    public function delete(int $id): void;
}
