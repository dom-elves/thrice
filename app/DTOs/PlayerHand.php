<?php

namespace App\DTOs;

use App\Enums\Hands;
use Illuminate\Support\Collection;

readonly class PlayerHand
{
    public function __construct(
        public int $gameUserId,
        public int $rank,      // enum: what kind of hand
        public Collection $cards,    // the five Card objects
    ) {}
}