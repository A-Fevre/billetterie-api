<?php

namespace App\Application\Listeners;

use App\Application\Events\TicketPurchased;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SendTicketConfirmationEmail implements ShouldQueue
{
    public string $queue = 'notifications';

    public function handle(TicketPurchased $event): void
    {
        Log::info('Sending ticket confirmation email', [
            'ticket_id' => $event->ticket->id,
            'user_id'   => $event->ticket->user_id,
        ]);

        // Mail::to($event->ticket->user)->send(new TicketConfirmationMail($event->ticket));
    }
}
