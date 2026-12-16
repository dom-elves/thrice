<?php

use App\Jobs\StoreHand;
use App\Models\User;
use Database\Seeders\HandSeeder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;

beforeEach(function () {
    Redis::flushDB();

    
});

test('locking a hand stores it in the db', function () {

});

test('being the only user to lock a hand does not end the hand', function () {

});

test('last user to lock hand ends the hand', function () {

});

