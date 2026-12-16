<?php

use Illuminate\Support\Facades\Redis;

beforeEach(function () {
    Redis::flushDB();

});

test('locking a hand stores it in the db', function () {});

test('being the only user to lock a hand does not end the hand', function () {});

test('last user to lock hand ends the hand', function () {});
