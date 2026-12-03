<?php

namespace App\Jobs;

use App\Models\GameUserHand;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;

class StoreHand implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     *
     * @param  Collection<int, mixed>  $cards
     */
    public function __construct(
        public Collection $cards,
        public string $gameUserId,
        public string $handId,
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        GameUserHand::create([
            'game_user_id' => $this->gameUserId,
            'hand_id' => $this->handId,
            'bottom_cards' => json_encode([
                'bottom_card_1' => $this->cards[0]->shorthand,
                'bottom_card_2' => $this->cards[1]->shorthand,
            ]),
            'middle_cards' => json_encode([
                'middle_card_1' => $this->cards[2]->shorthand,
                'middle_card_2' => $this->cards[3]->shorthand,
            ]),
            'top_cards' => json_encode([
                'top_card_1' => $this->cards[4]->shorthand,
                'top_card_2' => $this->cards[5]->shorthand,
            ]),
        ]);
    }
}
