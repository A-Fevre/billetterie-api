<?php

namespace App\Interfaces\Http\Controllers;

use App\Application\CancelTicket\CancelTicketService;
use App\Application\PurchaseTicket\PurchaseTicketCommand;
use App\Application\PurchaseTicket\PurchaseTicketService;
use App\Domain\Ticket\TicketRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Interfaces\Http\Requests\PurchaseTicketRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use RuntimeException;

class TicketController extends Controller
{
    public function __construct(
        private PurchaseTicketService $purchaseService,
        private CancelTicketService $cancelService,
        private TicketRepositoryInterface $ticketRepository,
    ) {}

    #[OA\Get(
        path: '/tickets',
        summary: 'List tickets for the authenticated user',
        security: [['sanctum' => []]],
        tags: ['Tickets'],
        responses: [
            new OA\Response(response: 200, description: 'List of tickets'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $tickets = $this->ticketRepository->findByUser($request->user()->id);

        return response()->json($tickets);
    }

    #[OA\Post(
        path: '/events/{eventId}/tickets/purchase',
        summary: 'Purchase a ticket for an event',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['type', 'quantity', 'payment_intent_id'],
                properties: [
                    new OA\Property(property: 'type', type: 'string', enum: ['standard', 'early_bird', 'vip'], example: 'standard'),
                    new OA\Property(property: 'quantity', type: 'integer', example: 2),
                    new OA\Property(property: 'payment_intent_id', type: 'string', example: 'pi_3abc123'),
                ]
            )
        ),
        tags: ['Tickets'],
        parameters: [
            new OA\Parameter(name: 'eventId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 201, description: 'Ticket purchased'),
            new OA\Response(response: 422, description: 'Purchase failed'),
        ]
    )]
    public function purchase(PurchaseTicketRequest $request, int $eventId): JsonResponse
    {
        try {
            $command = new PurchaseTicketCommand(
                eventId: $eventId,
                userId: $request->user()->id,
                ticketType: $request->validated('type'),
                quantity: $request->validated('quantity'),
                paymentIntentId: $request->validated('payment_intent_id'),
            );

            $ticket = $this->purchaseService->execute($command);

            return response()->json($ticket, 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    #[OA\Get(
        path: '/tickets/{id}',
        summary: 'Get a ticket',
        security: [['sanctum' => []]],
        tags: ['Tickets'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Ticket details'),
            new OA\Response(response: 404, description: 'Ticket not found'),
        ]
    )]
    public function show(int $id, Request $request): JsonResponse
    {
        $ticket = $this->ticketRepository->findById($id);

        if ($ticket === null || $ticket->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Ticket not found.'], 404);
        }

        return response()->json($ticket->load('event'));
    }

    #[OA\Post(
        path: '/tickets/{id}/cancel',
        summary: 'Cancel a ticket',
        security: [['sanctum' => []]],
        tags: ['Tickets'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Ticket cancelled'),
            new OA\Response(response: 422, description: 'Cancellation failed'),
        ]
    )]
    public function cancel(int $id, Request $request): JsonResponse
    {
        try {
            $this->cancelService->execute($id, $request->user()->id);

            return response()->json(['message' => 'Ticket cancelled successfully.']);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
