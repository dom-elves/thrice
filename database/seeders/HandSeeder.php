<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\GameUser;
use App\Models\GameUserHand;
use App\Models\Hand;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\Game\GameUserHandSeeder;
use Database\Seeders\Game\RowSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Redis;

class HandSeeder extends Seeder
{
    /**
     * Seeder for creating different hands, just need to change configs.
     * By default, this will create a game with two users, and configs are only
     * necessary to change on user [0], the subject.
     *
     * user[0] will always use reds, user[1] will always use blacks, as will middle & top.
     * Any quads/trips/2p etc will be Aces & Kings
     *
     * Royal flush
     * - bottom: ['Jh', 'Qh', '10h', '2d', '3d'],
     * - user: ['Ah', 'Kh', '2d', '4d', '6d', '8d'],
     *
     * Straight flush (ace low)
     * - bottom: ['3h', '4h', '5h', '2d', '3d'],
     * - user: ['Ah', '2h', '2d', '4d', '6d', '8d'],
     *
     * Quads
     * - bottom: ['As', 'Ac', '5h', '2d', '3d'],
     * - user: ['Ah', 'Ad', '2d', '4d', '6d', '8d'],
     *
     * House
     * - bottom: ['As', '10d', '10h', '2d', '3d'],
     * - user: ['Ah', 'Ad', '2d', '4d', '6d', '8d'],
     *
     * Flush
     * - bottom: ['Jh', 'Qh', '10h', '2d', '3d'],
     * - user: ['4h', 'Kh', '2d', '4d', '6d', '8d'],
     *
     * Straight (ace low)
     * - bottom: ['3h', '4h', '5h', '9d', '3d'],
     * - user: ['Ah', '2d', '2h', '4d', '6d', '8d'],
     *
     * Trips
     * - bottom: ['As', 'Ac', '5h', '2d', '3d'],
     * - user: ['Ah', '7h', '2d', '4d', '6d', '8d'],
     *
     * Two Pair
     * - bottom: ['Ad', '10d', '10h', '2d', '3d'],
     * - user: ['Ah', '7d', '2d', '4d', '6d', '8d'],
     *
     * Pair
     * - bottom: ['Ad', 'Qh', '10h', '2d', '3d'],
     * - user: ['Ah', '7d', '2d', '4d', '6d', '8d'],
     *
     * High Card
     * - bottom: ['6h', '10d', '9h', '2d', '3d'],
     * - user: ['Ah', 'Kd', '2d', '4d', '6d', '8d'],
     */
    public function run(): void
    {
        Redis::flushDB();

        $game = Game::factory()->create([
            'name' => 'seed game',
            'code' => 'seedgame',
            'started' => true,
        ]);

        $hand = Hand::factory()->create([
            'game_id' => $game->id,
        ]);

        $this->call(UserSeeder::class);

        Redis::hmset("game:{$game->code}", [
            'name' => $game->name,
            'code' => 'seedgame',
            'hands' => 0,
            'started' => $game->started,
            'finished' => $game->finished,
        ]);

        $users = User::query()->orderBy('id')->take(2)->get();

        foreach ($users as $user) {
            GameUser::factory()->create([
                'user_id' => $user->id,
                'game_id' => $game->id,
                'in_game' => true,
            ]);
        }

        $gameUsers = GameUser::query()->orderBy('id')->take(2)->get();

        Redis::hmset("game_seats:{$game->code}", [
            '0' => $gameUsers[0]->id,
            '1' => $gameUsers[1]->id,
            '2' => '',
            '3' => '',
            '4' => '',
            '5' => '',
        ]);

        foreach ($gameUsers as $gameUser) {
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

        $user_0_cards = ['Ah', '7d', '2d', '4d', '6d', '8d'];
        $user_1_cards = ['10c', '10s', '2d', '4d', '6d', '8d'];
        // default is ['2c', '4c', '6c', '8c', '10c', 'Jc'],

        GameUserHand::factory()->create([
            'hand_id' => $hand->id,
            'game_user_id' => $gameUsers[0]->id,
            'bottom_cards' => json_encode([
                'bottom_card_1' => $user_0_cards[0],
                'bottom_card_2' => $user_0_cards[1],
            ]),
            'middle_cards' => json_encode([
                'middle_card_1' => $user_0_cards[2],
                'middle_card_2' => $user_0_cards[3],
            ]),
            'top_cards' => json_encode([
                'top_card_1' => $user_0_cards[4],
                'top_card_2' => $user_0_cards[5],
            ]),
        ]);

        GameUserHand::factory()->create([
            'hand_id' => $hand->id,
            'game_user_id' => $gameUsers[1]->id,
            'bottom_cards' => json_encode([
                'bottom_card_1' => $user_1_cards[0],
                'bottom_card_2' => $user_1_cards[1],
            ]),
            'middle_cards' => json_encode([
                'middle_card_1' => $user_1_cards[2],
                'middle_card_2' => $user_1_cards[3],
            ]),
            'top_cards' => json_encode([
                'top_card_1' => $user_1_cards[4],
                'top_card_2' => $user_1_cards[5],
            ]),
        ]);
        // rows
        $this->call(RowSeeder::class, false, // false is for silent in console or something
            [
                'game' => $game,
                'row' => 'bottom',
                'cards' => ['Ad', 'Qh', '10h', '2d', '3d'], // change me
            ]);

        $this->call(RowSeeder::class, false,
            [
                'game' => $game,
                'row' => 'middle',
                'cards' => ['2s', '4s', '6s', '8s', '10s'],
            ]);

        $this->call(RowSeeder::class, false,
            [
                'game' => $game,
                'row' => 'top',
                'cards' => ['3s', '7s', '3c', '7c', 'Qc'],
            ]);

        // users
        $this->call(GameUserHandSeeder::class, false,
            [
                'gameUser' => $gameUsers[0],
                'cards' => $user_0_cards, // and change me
            ]);

        $this->call(GameUserHandSeeder::class, false,
            [
                'gameUser' => $gameUsers[1],
                'cards' => $user_1_cards,
            ]);
    }
}
