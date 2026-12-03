<?php

namespace App\Models;

use App\Models\Game;
use App\Models\GamUserHand;
use Database\Factories\HandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $game_id
 */
#[Fillable(['game_id'])]

class Hand extends Model
{
    /** @use HasFactory<HandFactory> */
    use HasFactory;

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
    public function gameUserHands()
    {
        return $this->hasMany(GameUserHand::class);
    }
}
