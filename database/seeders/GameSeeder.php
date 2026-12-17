<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\GameUser;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Redis;

class GameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Add a game w/seats to the DB and Redis. The idea is to create an unstarted game, with no one sat down.
     */
    public function run(): void
    {
        $game = Game::factory()->create([
            'name' => 'seeded game',
            'code' => 'seedgame',
            'private' => false,
            'hands' => 0,
            'started' => 0,
            'finished' => 0,
        ]);

        Redis::hmset("game:{$game->code}", [
            'name' => $game->name,
            'code' => $game->code,
            'hands' => $game->hands,
            'started' => $game->started,
            'finished' => $game->finished,
        ]);

        Redis::hmset("game_seats:{$game->code}", [
            '0' => '',
            '1' => '',
            '2' => '',
            '3' => '',
            '4' => '',
            '5' => '',
        ]);
    }
}
