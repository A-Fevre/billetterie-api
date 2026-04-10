<?php

namespace Tests\Unit\Application;

use App\Application\CancelTicket\CancelTicketService;
use App\Application\Events\TicketCancelled;
use App\Domain\Ticket\TicketModel;
use App\Domain\Ticket\TicketRepositoryInterface;
use App\Domain\Ticket\TicketStatus;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class CancelTicketServiceTest extends TestCase
{
    private TicketRepositoryInterface $ticketRepository;

    private CancelTicketService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ticketRepository = $this->createMock(TicketRepositoryInterface::class);
        $this->service = new CancelTicketService($this->ticketRepository);
    }

    public function test_should_cancel_ticket_and_dispatch_event(): void
    {
        // Arrange
        Event::fake();

        $ticket = new TicketModel;
        $ticket->id = 1;
        $ticket->user_id = 42;
        $ticket->status = TicketStatus::CONFIRMED;

        $this->ticketRepository->method('findById')->willReturn($ticket);
        $this->ticketRepository->method('save')->willReturnCallback(fn (TicketModel $t) => $t);

        // Act
        $this->service->execute(1, 42);

        // Assert
        $this->assertSame(TicketStatus::CANCELLED, $ticket->status);
        Event::assertDispatched(TicketCancelled::class);
    }

    public function test_should_throw_when_ticket_not_found(): void
    {
        // Arrange
        $this->ticketRepository->method('findById')->willReturn(null);

        // Assert + Act
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Ticket not found.');

        $this->service->execute(999, 1);
    }

    public function test_should_throw_when_user_does_not_own_ticket(): void
    {
        // Arrange
        $ticket = new TicketModel;
        $ticket->id = 1;
        $ticket->user_id = 10;
        $ticket->status = TicketStatus::CONFIRMED;

        $this->ticketRepository->method('findById')->willReturn($ticket);

        // Assert + Act
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unauthorized.');

        $this->service->execute(1, 99);
    }

    public function test_should_throw_when_ticket_is_not_cancellable(): void
    {
        // Arrange
        $ticket = new TicketModel;
        $ticket->id = 1;
        $ticket->user_id = 42;
        $ticket->status = TicketStatus::CANCELLED;

        $this->ticketRepository->method('findById')->willReturn($ticket);

        // Assert + Act
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Ticket cannot be cancelled.');

        $this->service->execute(1, 42);
    }

    public function test_should_cancel_pending_ticket(): void
    {
        // Arrange
        Event::fake();

        $ticket = new TicketModel;
        $ticket->id = 1;
        $ticket->user_id = 42;
        $ticket->status = TicketStatus::PENDING;

        $this->ticketRepository->method('findById')->willReturn($ticket);
        $this->ticketRepository->method('save')->willReturnCallback(fn (TicketModel $t) => $t);

        // Act
        $this->service->execute(1, 42);

        // Assert
        $this->assertSame(TicketStatus::CANCELLED, $ticket->status);
    }
}
