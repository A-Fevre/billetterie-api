<?php

namespace App\Interfaces\Http\Controllers;

use App\Domain\Event\EventRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Interfaces\Http\Requests\StoreEventRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function __construct(private EventRepositoryInterface $eventRepository) {}

    public function index(): JsonResponse
    {
        $events = $this->eventRepository->paginate(perPage: 15);

        return response()->json($events);
    }

    public function show(int $id): JsonResponse
    {
        $event = $this->eventRepository->findById($id);

        if ($event === null) {
            return response()->json(['message' => 'Event not found.'], 404);
        }

        return response()->json($event);
    }

    public function store(StoreEventRequest $request): JsonResponse
    {
        $event = $this->eventRepository->save(
            new \App\Domain\Event\EventModel([
                ...$request->validated(),
                'user_id'            => $request->user()->id,
                'capacity_remaining' => $request->validated('capacity'),
            ])
        );

        return response()->json($event, 201);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->eventRepository->delete($id);

        return response()->json(null, 204);
    }
}
