<?php

namespace App\Domain\Ticket;

use App\Domain\Event\EventModel;
use Database\Factories\TicketModelFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketModel extends Model
{
    /** @use HasFactory<TicketModelFactory> */
    use HasFactory;

    protected static function newFactory(): Factory
    {
        return TicketModelFactory::new();
    }

    protected $table = 'tickets';

    protected $fillable = [
        'user_id',
        'event_id',
        'type',
        'status',
        'price_cents',
        'currency',
        'payment_intent_id',
        'qr_token',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'status' => TicketStatus::class,
        'type' => TicketType::class,
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(EventModel::class, 'event_id');
    }

    public function isPending(): bool
    {
        return $this->status === TicketStatus::PENDING;
    }

    public function isConfirmed(): bool
    {
        return $this->status === TicketStatus::CONFIRMED;
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, [TicketStatus::PENDING, TicketStatus::CONFIRMED]);
    }
}
