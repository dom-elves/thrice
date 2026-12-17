<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\GameUser;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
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
    }
}
