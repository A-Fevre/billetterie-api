<?php

namespace App\Providers;

use App\Application\Events\TicketPurchased;
use App\Application\Listeners\DecrementEventCapacity;
use App\Application\Listeners\GenerateTicketQrCode;
use App\Application\Listeners\SendTicketConfirmationEmail;
use App\Domain\Event\EventRepositoryInterface;
use App\Domain\Ticket\TicketRepositoryInterface;
use App\Infrastructure\Persistence\EloquentEventRepository;
use App\Infrastructure\Persistence\EloquentTicketRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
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

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('api', fn (Request $request): Limit => $request->user()
            ? Limit::perMinute(60)->by($request->user()->id)
            : Limit::perMinute(20)->by($request->ip())
        );

        RateLimiter::for('purchase', fn (Request $request): Limit => Limit::perMinute(5)->by((string) $request->user()?->id));
    }
}
