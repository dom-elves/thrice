<?php

namespace App\Listeners\Game;

use App\Events\Game\HandOver;

class CalculateWinner
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(HandOver $event): void
    {
        $hands = $event->hand->gameUserHands;

    }
}
