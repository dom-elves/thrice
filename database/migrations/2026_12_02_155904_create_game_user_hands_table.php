<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('game_user_hands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_user_id');
            $table->foreignId('hand_id');
            $table->json('bottom_cards');
            $table->string('bottom_hand_rank')->nullable();
            $table->json('middle_cards');
            $table->string('middle_hand_rank')->nullable();
            $table->json('top_cards');
            $table->string('top_hand_rank')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('game_user_hands');
    }
};
