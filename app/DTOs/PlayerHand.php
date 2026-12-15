<?php

namespace App\DTOs;

use App\Enums\HandRank;
use App\ValueObjects\Card;
use Illuminate\Support\Collection;

readonly class PlayerHand
{
    /** @param Collection<int, Card> $cards */
    public function __construct(
        public int $gameUserId,
        public HandRank $handRank,
        public Collection $cards,
    ) {}
}
