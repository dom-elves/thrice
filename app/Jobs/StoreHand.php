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
        public array $cards,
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
        GameUserHand::updateOrCreate([
            'game_user_id' => $this->gameUserId,
            'hand_id' => $this->handId,
            'bottom_cards' => json_encode([
                'bottom_card_1' => $this->cards['bottom_card_1'],
                'bottom_card_2' => $this->cards['bottom_card_2'],
            ]),
            'middle_cards' => json_encode([
                'middle_card_1' => $this->cards['middle_card_1'],
                'middle_card_2' => $this->cards['middle_card_2'],
            ]),
            'top_cards' => json_encode([
                'top_card_1' => $this->cards['top_card_1'],
                'top_card_2' => $this->cards['top_card_2'],
            ]),
        ]);
    }
}
