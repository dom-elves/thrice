<?php

namespace App\Listeners\Game;

use App\DTOs\PlayerHand;
use App\Events\Game\BroadcastResults;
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
     * - notify user
     */
    public function handle(HandOver $event): void
    {
        $hands = $event->hand->gameUserHands;
        $game = $event->hand->game;

        $deckService = new DeckService($game);

        $bottomHands = collect();
        $middleHands = collect();
        $topHands = collect();

        foreach ($hands as $hand) {
            // bottom
            $bottomCards = collect($hand->bottom_cards);

            $bottomHand = $deckService->calcHand($bottomCards, 'bottom');
            dd($bottomHand);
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
            $middleCards = collect($hand->middle_cards);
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

            // top
            $topCards = collect($hand->top_cards);
            $topHand = $deckService->calcHand($topCards, 'top');

            $hand->update([
                'top_hand_rank' => $topHand['hand_rank']->rank(),
            ]);

            $topHand['game_user_id'] = $hand->gameUser->id;

            $playerTopHand = new PlayerHand(
                gameUserId: $hand->game_user_id,
                handRank: $topHand['hand_rank'],
                cards: $topHand['cards'],
            );

            $topHands->push($playerTopHand);
        }
        dd($bottomHands);
        $bottomWinner = $deckService->calcWinner($bottomHands);
        $middleWinner = $deckService->calcWinner($middleHands);
        $topWinner = $deckService->calcWinner($topHands);

        event(new BroadcastResults($game, $bottomWinner, $middleWinner, $topWinner));
    }
}
