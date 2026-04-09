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
use RuntimeException;

class TicketController extends Controller
{
    public function __construct(
        private PurchaseTicketService $purchaseService,
        private CancelTicketService $cancelService,
        private TicketRepositoryInterface $ticketRepository,
    ) {}

    public function purchase(PurchaseTicketRequest $request, int $eventId): JsonResponse
    {
        try {
            $command = new PurchaseTicketCommand(
                eventId:         $eventId,
                userId:          $request->user()->id,
                ticketType:      $request->validated('type'),
                quantity:        $request->validated('quantity'),
                paymentIntentId: $request->validated('payment_intent_id'),
            );

            $ticket = $this->purchaseService->execute($command);

            return response()->json($ticket, 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(int $id, Request $request): JsonResponse
    {
        $ticket = $this->ticketRepository->findById($id);

        if ($ticket === null || $ticket->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Ticket not found.'], 404);
        }

        return response()->json($ticket->load('event'));
    }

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
