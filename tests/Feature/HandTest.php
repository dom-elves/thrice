<?php

use App\Jobs\StoreHand;
use App\Models\User;
use Database\Seeders\HandSeeder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;

beforeEach(function () {
    $this->seed(HandSeeder::class);

    $this->user = User::first();
    $this->actingAs($this->user);
    $this->gameUser = $this->user->gameUsers()->first();
    $this->game = $this->gameUser->game;

    Queue::fake();
});

test('locking a hand stores it in the db', function () {});

test('user locking a royal flush is correctly evaluated', function () {
    // Redis::hmset("bottom:{$this->game->code}", [
    //     'flop_1' => 'Jh',
    //     'flop_2' => 'Qh',
    //     'flop_3' => '10h',
    //     'turn' => '2d',
    //     'river' => '3d',
    // ]);

    // $response = $this->post(route('hand.lock', $this->gameUser), [
    //     'cards' => [
    //         'bottom_card_1' => 'Ah',
    //         'bottom_card_2' => 'Kh',
    //         'middle_card_1' => '2d',
    //         'middle_card_2' => '4d',
    //         'top_card_1' => '6d',
    //         'top_card_2' => '8d',
    //     ],
    // ]);

    // Queue::assertPushed(StoreHand::class);

});
