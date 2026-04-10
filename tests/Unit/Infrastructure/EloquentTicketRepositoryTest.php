<?php

namespace Tests\Unit\Infrastructure;

use App\Domain\Event\EventModel;
use App\Domain\Ticket\TicketModel;
use App\Domain\Ticket\TicketStatus;
use App\Infrastructure\Persistence\EloquentTicketRepository;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentTicketRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private EloquentTicketRepository $repository;

    private User $user;

    private EventModel $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new EloquentTicketRepository;

        $this->user = User::factory()->create();
        $this->event = EventModel::factory()->create([
            'user_id' => $this->user->id,
        ]);
    }

    public function test_find_by_user_returns_tickets_for_user(): void
    {
        // Arrange
        TicketModel::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
        ]);

        $otherUser = User::factory()->create();
        TicketModel::factory()->create([
            'user_id' => $otherUser->id,
            'event_id' => $this->event->id,
        ]);

        // Act
        $tickets = $this->repository->findByUser($this->user->id);

        // Assert
        $this->assertCount(3, $tickets);
        foreach ($tickets as $ticket) {
            $this->assertSame($this->user->id, $ticket->user_id);
        }
    }

    public function test_find_by_user_returns_empty_array_when_no_tickets(): void
    {
        $tickets = $this->repository->findByUser($this->user->id);

        $this->assertIsArray($tickets);
        $this->assertEmpty($tickets);
    }

    public function test_count_confirmed_by_event_returns_correct_count(): void
    {
        // Arrange
        TicketModel::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'status' => TicketStatus::CONFIRMED->value,
        ]);

        TicketModel::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'status' => TicketStatus::PENDING->value,
        ]);

        // Act
        $count = $this->repository->countConfirmedByEvent($this->event->id);

        // Assert
        $this->assertSame(2, $count);
    }

    public function test_count_confirmed_by_event_returns_zero_when_none(): void
    {
        $count = $this->repository->countConfirmedByEvent($this->event->id);

        $this->assertSame(0, $count);
    }
}
