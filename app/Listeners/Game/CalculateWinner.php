<?php

namespace App\Listeners\Game;

use App\DTOs\PlayerHand;
use App\Events\Game\HandOver;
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
     * - calculate the rank of each hand for a given row, add to an array
     * - compare those values with calcWinner()
     * - any potential splits are calced within calcWinner()
     */
    public function handle(HandOver $event): void
    {
        $hands = $event->hand->gameUserHands;
        $game = $event->hand->game;

        $deckService = new DeckService($game);

        $bottomHands = collect();
        $middleHands = collect();

        foreach ($hands as $hand) {
            // bottom
            $bottomCards = collect(array_values((array) json_decode($hand->bottom_cards)));
            $bottomHand = $deckService->calcHand($bottomCards, 'bottom');

            $hand->update([
                'bottom_hand_rank' => $bottomHand['hand_rank']->rank(),
            ]);

            $bottomHand['game_user_id'] = $hand->gameUser->id;

            $playerBottomHand = new PlayerHand(
                gameUserId: $hand->game_user_id,
                handRank: $bottomHand['hand_rank'],
                cards: $bottomHand['cards'],
            );
            
            $bottomHands->push($playerBottomHand);

            // middle
            $middleCards = collect(array_values((array) json_decode($hand->middle_cards)));
            $middleHand = $deckService->calcHand($middleCards, 'middle');

            $hand->update([
                'middle_hand_rank' => $middleHand['hand_rank']->rank(),
            ]);

            $middleHand['game_user_id'] = $hand->gameUser->id;

            $playerMiddleHand = new PlayerHand(
                gameUserId: $hand->game_user_id,
                handRank: $middleHand['hand_rank'],
                cards: $middleHand['cards'],
            );

            $middleHands->push($playerMiddleHand);

            // // top
            // $topCards = collect(array_values((array) json_decode($hand->top_cards)));
            // $topHand = $deckService->calcHand($topCards, 'top');

            // $hand->update([
            //     'top_hand_rank' => $topHand['hand_rank']->rank(),
            // ]);

            // $topHand['game_user_id'] = $hand->gameUser->id;

            // $topHands->push(collect($topHand));
        }

        $bottomWinner = $deckService->calcWinner($bottomHands);
        // dd($bottomWinner);
        $middleWinner = $deckService->calcWinner($middleHands);
        dd('m', $middleWinner);
        $topOrder = $deckService->calcWinner($topHands);

        dd($bottomOrder[0], $middleOrder[0], $topOrder[0]);
    }
}
