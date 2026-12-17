<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\GameUser;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Redis;

class GameUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(Game $game, User $user, int $position): void
    {
        $gameUser = GameUser::factory()->create([
            'game_id' => $game->id,
            'user_id' => $user->id,
            'in_game' => true,
        ]);

        Redis::hmset("game_seats:{$game->code}", [
            $position => $gameUser->id,
        ]);

        Redis::hmset("game_user:{$gameUser->id}", [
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
    }
}
