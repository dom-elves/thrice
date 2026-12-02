<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $game_user_id
 * @property int $hand_id
 * @property json $hand_cards
 */
#[Fillable(['game_user_id', 'hand_id', 'bottom_cards', 'bottom_hand', 'middle_cards', 'middle_hand', 'top_cards', 'top_hand'])]

class GameUserHand extends Model
{
    /**
     * Game that the game hand belongs to.
     *
     * @return BelongsToOne<Game, $this>
     */
    public function gameUser()
    {
        return $this->belongsToOne(GameUser::class);
    }

    /**
     * Game that the game hand belongs to.
     *
     * @return BelongsToOne<Hand, $this>
     */
    public function hand()
    {
        return $this->belongsToOne(Hand::class);
    }
}
