<?php

namespace App\Domain\Pricing;

use App\Domain\Event\EventModel;
use App\Domain\Ticket\TicketType;
use App\Infrastructure\Pricing\EarlyBirdPricingStrategy;
use App\Infrastructure\Pricing\StandardPricingStrategy;
use App\Infrastructure\Pricing\VIPPricingStrategy;

class PricingContext
{
    public function __construct(private PricingStrategyInterface $strategy) {}

    public static function forTicketType(TicketType $type): self
    {
        $strategy = match ($type) {
            TicketType::EARLY_BIRD => new EarlyBirdPricingStrategy(),
            TicketType::VIP        => new VIPPricingStrategy(),
            TicketType::STANDARD   => new StandardPricingStrategy(),
        };

        return new self($strategy);
    }

    public function calculate(EventModel $event, int $quantity): int
    {
        return $this->strategy->calculate($event, $quantity);
    }
}
