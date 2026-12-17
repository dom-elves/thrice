<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\Hand;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Redis;

class LiveGameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Set the game to being live.
     * Take two users, create GameUsers for them.
     * As the game has started, it needs a Hand to link to the GameUserHands that will be in their own seeders.
     */
    public function run(): void
    {
        $game = Game::first();
        $game->update([
            'started' => 1,
        ]);

        Redis::hmset("game:{$game->code}", [
            'started' => 1,
        ]);

        $users = User::take(2)->get();

        Hand::factory()->create([
            'game_id' => $game->id,
        ]);

        foreach ($users as $index => $user) {
            $this->call(GameUserSeeder::class, false, [
                'game' => $game,
                'user' => $user,
                'position' => $index,
            ]);
        }
    }
}
