<?php

namespace App\Models;

use App\Models\GameUser;
use App\Models\Hand;
use Database\Factories\GameUserHandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $game_user_id
 * @property int $hand_id
 * @property array<int, string> $bottom_cards
 * @property string $bottom_hand
 * @property array<int, string> $middle_cards
 * @property string $middle_hand
 * @property array<int, string> $top_cards
 * @property string $top_hand
 */
#[Fillable(['game_user_id', 'hand_id', 'bottom_cards', 'bottom_hand', 'middle_cards', 'middle_hand', 'top_cards', 'top_hand'])]

class GameUserHand extends Model
{
    /** @use HasFactory<GameUserHandFactory> */
    use HasFactory;

    /**
     * Game that the game hand belongs to.
     *
     * @return BelongsTo<GameUser, $this>
     */
    public function gameUser()
    {
        return $this->belongsTo(GameUser::class);
    }

    /**
     * Game that the game hand belongs to.
     *
     * @return BelongsTo<Hand, $this>
     */
    public function hand()
    {
        return $this->belongsTo(Hand::class);
    }
}
