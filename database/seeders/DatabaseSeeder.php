<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Redis;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Redis::flushDB();

        $this->call([
            UserSeeder::class, // users, so you can log in
            GameSeeder::class, // unstarted game
            LiveGameSeeder::class, // game that has started, with users seated
        ]);

        // at this stage, we have:
        // - two users
        // - both sat at the table
        // - game has started
        // - no hands dealt
        // so the next thing to do, is pick from the seeders which hand to deal
    }
}
