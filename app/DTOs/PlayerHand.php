<?php

namespace App\DTOs;

use App\Enums\HandRank;
use Illuminate\Support\Collection;

readonly class PlayerHand
{
    /** @param Collection<int, object> $cards */
    public function __construct(
        public int $gameUserId,
        public HandRank $handRank,      // enum: what rank of hand
        public Collection $cards,       // the five Card objects from the 7 possible cards, to make a hand
    ) {}
}
