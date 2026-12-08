<?php

namespace App\Listeners\Game;

use App\Events\Game\HandOver;
use App\Models\GameUserHand;
use App\Services\DeckService;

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
        $game = $event->hand->game;

        $deckService = new DeckService($game);
        
        foreach ($hands as $hand) {
            // bottom
            $bottomCards = collect(array_values((array) json_decode($hand->bottom_cards)));
            $bottomHand = $deckService->calcHand($bottomCards, 'bottom');

            $hand->update([
                'bottom_hand_rank' => $bottomHand['hand_rank']->rank(),
            ]);

            $bottomHand['game_user_id'] = $hand->gameUser->id;

            $bottomHands[] = $bottomHand;

            // middle
            $middleCards = collect(array_values((array) json_decode($hand->middle_cards)));
            $middleHand = $deckService->calcHand($middleCards, 'middle');

            $hand->update([
                'middle_hand_rank' => $middleHand['hand_rank']->rank(),
            ]);

            $middleHand['game_user_id'] = $hand->gameUser->id;

            $middleHands[] = $middleHand;

            // top
            $topCards = collect(array_values((array) json_decode($hand->top_cards)));
            $topHand = $deckService->calcHand($topCards, 'top');

            $hand->update([
                'top_hand_rank' => $topHand['hand_rank']->rank(),
            ]);

            $topHand['game_user_id'] = $hand->gameUser->id;

            $topHands[] = $topHand;
        }

        $bottomOrder = $deckService->calcWinner(collect($bottomHands));
        $middleOrder = $deckService->calcWinner(collect($middleHands));
        $topOrder = $deckService->calcWinner(collect($topHands));
        
        dd($bottomOrder[0], $middleOrder[0], $topOrder[0]);
    }
}
