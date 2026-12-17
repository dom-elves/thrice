<?php

namespace App\Events\Game;

use App\DTOs\PlayerHand;
use App\Models\Game;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BroadcastResults implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Game $game,
        public PlayerHand $bottom,
        public PlayerHand $middle,
        public PlayerHand $top,
    ) {
        //
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PresenceChannel("App.Models.Game.{$this->game->id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'hand.results';
    }

    /**
     * Get the data that should be broadcast with the event.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'results' => [
                'bottom' => [
                    'message' => "{$this->bottom->gameUserId} wins the bottom row with a {$this->bottom->handRank->value}",
                    'cards' => $this->bottom->cards,
                ],
                'middle' => [
                    'message' => "{$this->middle->gameUserId} wins the middle row with a {$this->middle->handRank->value}",
                    'cards' => $this->middle->cards,
                ],
                'top' => [
                    'message' => "{$this->top->gameUserId} wins the top row with a {$this->top->handRank->value}",
                    'cards' => $this->top->cards,
                ],
            ],
        ];
    }
}
