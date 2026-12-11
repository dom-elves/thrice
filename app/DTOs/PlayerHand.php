<?php

namespace App\DTOs;

use App\Enums\HandRank;
use Illuminate\Support\Collection;

readonly class PlayerHand
{
    public function __construct(
        public int $gameUserId,
        public HandRank $handRank,      // enum: what kind of hand
        public Collection $cards,    // the five Card objects
    ) {}
}
