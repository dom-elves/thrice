<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $game_id
 */
#[Fillable(['game_id'])]

class Hand extends Model
{
    /**
     * Game that the game hand belongs to.
     *
     * @return BelongsTo<Game, $this>
     */
    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    /**
     * Game that the game hand belongs to.
     *
     * @return HasMany<GameUserHand, $this>
     */
    public function hands()
    {
        return $this->hasMany(GameUserHand::class);
    }
}
