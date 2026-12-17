<?php

use App\Events\Game\Deal;
use App\Jobs\StoreHand;
use App\Models\Game;
use App\Models\GameUser;
use App\Models\GameUserHand;
use App\Models\Hand;
use App\Models\User;
use App\Services\DeckService;
use Database\Seeders;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;

beforeEach(function () {
    Redis::flushDB();

    $this->seed(HandSeeder::class);

    $this->user = User::first();
    $this->actingAs($this->user);
});

// no, this is all buggered actually
// job is not built, needs manual testing
// need to sort out the array cast thing cause it is annoying
test('locking a hand stores it in the db', function () {
    Queue::fake();

    $gameUser = $this->user->gameUsers->first();
    $hand = GameUserHand::where('game_user_id', $gameUser->id)->first();

    $cards = array_merge(
        json_decode($hand->bottom_cards, true),
        json_decode($hand->middle_cards, true),
        json_decode($hand->top_cards, true),
    );

    $cards = array_combine(
        array_keys($cards),
        array_reverse(array_values($cards))
    );

    $response = $this->post(route('hand.lock', $gameUser), [
        'cards' => $cards,
    ]);
    
    Queue::assertPushed(StoreHand::class);
});

test('being the only user to lock a hand does not end the hand', function () {});

test('last user to lock hand ends the hand', function () {});
