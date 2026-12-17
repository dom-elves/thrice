<?php

namespace App\Services;

use App\Actions\Game\CreateGameAction;
use App\Events\Game\Deal;
use App\Events\GameUser\Sit;
use App\Events\GameUser\Stand;
use App\Models\Game;
use App\Models\GameUser;
use App\Models\Hand;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

/**
 * Service layer for handing game logic, basically anything that interacts with Redis.
 * - creating
 * - starting
 * - sit (joining)
 * - stand (leaving)
 */
class GameService
{
    /**
     * Create an instance of the game in Redis
     * - call action for creating game
     * - set in redis
     *
     * @param  array<string, string>  $data
     */
    public function create(array $data): Game
    {
        $game = app(CreateGameAction::class)->execute($data);

        Redis::hmset("game:{$game->code}", [
            'name' => $game->name,
            // don't think i need pw here
            'hands' => 0,
            'started' => $game->started,
            'finished' => $game->finished,
            // start time to be done later
        ]);

        Redis::hmset("game_seats:{$game->code}", [
            '0' => '',
            '1' => '',
            '2' => '',
            '3' => '',
            '4' => '',
            '5' => '',
        ]);

        // todo: maybe add automatic seating for created game?

        return $game;
    }

    /**
     * Start the game.
     * - re-fetch the game with lockForUpdate, to prevent race conditions
     * - wrap start in mysql & redis in a transaction
     */
    public function start(Game $game): void
    {
        $game = Game::query()->lockForUpdate()->find($game->id);

        DB::transaction(function () use ($game) {
            $game->update(['started' => true]);

            Redis::hmset("game:{$game->code}", [
                'started' => true,
            ]);

            // todo: this will need to be moved into a separate 'round'
            // function or sometihng when i get to making the game loop
            Hand::create([
                'game_id' => $game->id,
            ]);
        });

        Deal::dispatch($game);
    }

    /**
     * Sit at the table of a game.
     * - set game user in redis
     * - update status to in game
     * - broadcast to table
     *
     * @param  GameUser  $gameUser
     * @param  int  $position
     */
    public function sit($gameUser, $position): void
    {
        $key = "game_user:{$gameUser->id}";

        Redis::hmset($key, [
            'game_id' => $gameUser->game->id,
            'user_id' => $gameUser->user->id,
            'name' => $gameUser->getAttribute('name'),
            'start_balance' => $gameUser->start_balance,
            'end_balance' => $gameUser->end_balance,
            'join_time' => Carbon::now()->toDateTimeString(),
            'leave_time' => '',
            'in_game' => 1,
            'hand_locked' => 0,
        ]);

        Redis::hmset("game_seats:{$gameUser->game->code}", [
            $position => $gameUser->id,
        ]);

        $gameUser->update([
            'in_game' => true,
        ]);

        event(new Sit($gameUser));
    }

    /**
     * Stand at the table of a game. Just the inverse of sit()
     * - remove user from redis
     * - update in game status to false
     * - broadcast to table
     *
     * @param  GameUser  $gameUser
     * @param  int  $position
     */
    public function stand($gameUser, $position): void
    {
        // this will eventually need to include a bunch of logic for game state
        // but for now, just as if the user is leaving the game without doing anything

        $key = "game_user:{$gameUser->id}";

        Redis::hgetdel($key, [
            'game_id',
            'user_id',
            'name',
            'start_balance',
            'end_balance',
            'join_time',
            'leave_time',
            'in_game',
            'hand_locked',
        ]);

        Redis::hmset("game_seats:{$gameUser->game->code}", [
            $position => '',
        ]);

        $gameUser->update([
            // balance incr
            'in_game' => false,
        ]);

        event(new Stand($gameUser));
    }
}
