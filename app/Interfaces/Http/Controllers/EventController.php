<?php

namespace App\Interfaces\Http\Controllers;

use App\Domain\Event\EventModel;
use App\Domain\Event\EventRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Interfaces\Http\Requests\StoreEventRequest;
use Illuminate\Http\JsonResponse;

class EventController extends Controller
{
    public function __construct(private EventRepositoryInterface $eventRepository) {}

    /**
     * @OA\Get(
     *     path="/events",
     *     summary="List paginated events",
     *     tags={"Events"},
     *     security={{"sanctum":{}}},
     *
     *     @OA\Response(response=200, description="Paginated list of events"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function index(): JsonResponse
    {
        $events = $this->eventRepository->paginate(perPage: 15);

        return response()->json($events);
    }

    /**
     * @OA\Get(
     *     path="/events/{id}",
     *     summary="Get a single event",
     *     tags={"Events"},
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=200, description="Event details"),
     *     @OA\Response(response=404, description="Event not found")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $event = $this->eventRepository->findById($id);

        if ($event === null) {
            return response()->json(['message' => 'Event not found.'], 404);
        }

        return response()->json($event);
    }

    /**
     * @OA\Post(
     *     path="/events",
     *     summary="Create a new event",
     *     tags={"Events"},
     *     security={{"sanctum":{}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\JsonContent(
     *             required={"title","date","capacity","price"},
     *
     *             @OA\Property(property="title", type="string", example="Concert Jazz"),
     *             @OA\Property(property="date", type="string", format="date-time", example="2025-12-01T20:00:00Z"),
     *             @OA\Property(property="capacity", type="integer", example=200),
     *             @OA\Property(property="price", type="number", format="float", example=29.99),
     *             @OA\Property(property="description", type="string", example="Une soirée jazz exceptionnelle")
     *         )
     *     ),
     *
     *     @OA\Response(response=201, description="Event created"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(StoreEventRequest $request): JsonResponse
    {
        $event = $this->eventRepository->save(
            new EventModel([
                ...$request->validated(),
                'user_id' => $request->user()->id,
                'capacity_remaining' => $request->validated('capacity'),
            ])
        );

        return response()->json($event, 201);
    }

    /**
     * @OA\Delete(
     *     path="/events/{id}",
     *     summary="Delete an event",
     *     tags={"Events"},
     *     security={{"sanctum":{}}},
     *
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response=204, description="Event deleted"),
     *     @OA\Response(response=404, description="Event not found")
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        $this->eventRepository->delete($id);

        return response()->json(null, 204);
    }
}
