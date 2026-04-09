<?php

namespace App\Domain\Event;

use App\Domain\Ticket\TicketModel;
use Database\Factories\EventModelFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventModel extends Model
{
    /** @use HasFactory<EventModelFactory> */
    use HasFactory;

    protected static function newFactory(): Factory
    {
        return EventModelFactory::new();
    }

    protected $table = 'events';

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'location',
        'date',
        'capacity',
        'capacity_remaining',
        'price_cents',
        'currency',
        'is_published',
    ];

    protected $casts = [
        'date' => 'datetime',
        'is_published' => 'boolean',
    ];

    public function tickets(): HasMany
    {
        return $this->hasMany(TicketModel::class, 'event_id');
    }

    public function hasCapacityFor(int $quantity): bool
    {
        return $this->capacity_remaining >= $quantity;
    }

    public function isUpcoming(): bool
    {
        return $this->date->isFuture();
    }
}
