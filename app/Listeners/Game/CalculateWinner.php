<?php

namespace App\Listeners\Game;

use App\Events\Game\HandOver;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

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
