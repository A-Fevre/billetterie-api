<?php

namespace Tests\Unit\Application;

use App\Application\Events\TicketPurchased;
use App\Application\PurchaseTicket\PurchaseTicketCommand;
use App\Application\PurchaseTicket\PurchaseTicketService;
use App\Domain\Event\EventModel;
use App\Domain\Event\EventRepositoryInterface;
use App\Domain\Ticket\TicketModel;
use App\Domain\Ticket\TicketRepositoryInterface;
use App\Domain\Ticket\TicketStatus;
use App\Domain\Ticket\TicketType;
use Carbon\Carbon;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class PurchaseTicketServiceTest extends TestCase
{
    private EventRepositoryInterface $eventRepository;

    private TicketRepositoryInterface $ticketRepository;

    private PurchaseTicketService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->eventRepository = $this->createMock(EventRepositoryInterface::class);
        $this->ticketRepository = $this->createMock(TicketRepositoryInterface::class);

        $this->service = new PurchaseTicketService(
            $this->eventRepository,
            $this->ticketRepository,
        );
    }

    public function test_should_create_pending_ticket_and_dispatch_event(): void
    {
        // Arrange
        Event::fake();

        $event = new EventModel;
        $event->id = 1;
        $event->price_cents = 1000;
        $event->currency = 'eur';
        $event->date = Carbon::now()->addDays(10);
        $event->capacity_remaining = 10;

        $this->eventRepository
            ->method('findAvailableById')
            ->willReturn($event);

        $this->ticketRepository
            ->method('save')
            ->willReturnCallback(fn (TicketModel $t) => $t);

        $command = new PurchaseTicketCommand(
            eventId: 1,
            userId: 42,
            ticketType: TicketType::STANDARD->value,
            quantity: 1,
            paymentIntentId: 'pi_test_123',
        );

        // Act
        $ticket = $this->service->execute($command);

        // Assert
        $this->assertSame(TicketStatus::PENDING, $ticket->status);
        $this->assertSame(1000, $ticket->price_cents);
        $this->assertSame(42, $ticket->user_id);
        $this->assertSame('pi_test_123', $ticket->payment_intent_id);
        Event::assertDispatched(TicketPurchased::class);
    }

    public function test_should_throw_when_event_not_found(): void
    {
        // Arrange
        $this->eventRepository
            ->method('findAvailableById')
            ->willReturn(null);

        $command = new PurchaseTicketCommand(
            eventId: 999,
            userId: 1,
            ticketType: TicketType::STANDARD->value,
            quantity: 1,
            paymentIntentId: 'pi_test',
        );

        // Assert + Act
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Event not found or not available.');

        $this->service->execute($command);
    }

    public function test_should_throw_when_not_enough_capacity(): void
    {
        // Arrange
        $event = new EventModel;
        $event->id = 1;
        $event->price_cents = 1000;
        $event->currency = 'eur';
        $event->date = Carbon::now()->addDays(10);
        $event->capacity_remaining = 1;

        $this->eventRepository
            ->method('findAvailableById')
            ->willReturn($event);

        $command = new PurchaseTicketCommand(
            eventId: 1,
            userId: 1,
            ticketType: TicketType::STANDARD->value,
            quantity: 5,
            paymentIntentId: 'pi_test',
        );

        // Assert + Act
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Not enough capacity remaining.');

        $this->service->execute($command);
    }

    public function test_should_apply_early_bird_pricing_when_event_is_far(): void
    {
        // Arrange
        Event::fake();

        $event = new EventModel;
        $event->id = 1;
        $event->price_cents = 1000;
        $event->currency = 'eur';
        $event->date = Carbon::now()->addDays(35);
        $event->capacity_remaining = 10;

        $this->eventRepository
            ->method('findAvailableById')
            ->willReturn($event);

        $this->ticketRepository
            ->method('save')
            ->willReturnCallback(fn (TicketModel $t) => $t);

        $command = new PurchaseTicketCommand(
            eventId: 1,
            userId: 1,
            ticketType: TicketType::EARLY_BIRD->value,
            quantity: 1,
            paymentIntentId: 'pi_test',
        );

        // Act
        $ticket = $this->service->execute($command);

        // Assert — 1000 * 0.80 = 800
        $this->assertSame(800, $ticket->price_cents);
    }
}
