<?php

use App\Events\Game\HandOver;
use App\Jobs\StoreHand;
use App\Models\GameUserHand;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;

beforeEach(function () {
    Redis::flushDB();

    $this->seed(HandSeeder::class);

    $this->user = User::first();
    $this->actingAs($this->user);
});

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

test('being the only user to lock a hand does not end the hand', function () {
    Event::fake();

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

    Event::assertNotDispatched(HandOver::class);
});

test('last user to lock hand ends the hand', function () {
    Event::fake();

    $gameUser = $this->user->gameUsers->first();
    $hand = GameUserHand::where('game_user_id', $gameUser->id)->first();

    $otherGameUser = $gameUser->game->gameUsers->reject(fn ($user) => $user->id == $gameUser->id)->first();

    Redis::hmset("game_user:{$otherGameUser->id}", [
        'hand_locked' => true,
    ]);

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

    Event::assertDispatched(HandOver::class);
});
