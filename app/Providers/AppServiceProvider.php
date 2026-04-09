<?php

namespace App\Providers;

use App\Application\Events\TicketCancelled;
use App\Application\Events\TicketPurchased;
use App\Application\Listeners\DecrementEventCapacity;
use App\Application\Listeners\GenerateTicketQrCode;
use App\Application\Listeners\SendTicketConfirmationEmail;
use App\Domain\Event\EventRepositoryInterface;
use App\Domain\Ticket\TicketRepositoryInterface;
use App\Infrastructure\Persistence\EloquentEventRepository;
use App\Infrastructure\Persistence\EloquentTicketRepository;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EventRepositoryInterface::class, EloquentEventRepository::class);
        $this->app->bind(TicketRepositoryInterface::class, EloquentTicketRepository::class);
    }

    public function boot(): void
    {
        // Observer pattern — listeners réagissent aux événements domaine
        Event::listen(TicketPurchased::class, SendTicketConfirmationEmail::class);
        Event::listen(TicketPurchased::class, GenerateTicketQrCode::class);
        Event::listen(TicketPurchased::class, DecrementEventCapacity::class);
    }
}
