<?php

namespace App\Http\Controllers;

use App\Models\GameUser;
use App\Models\Hand;
use App\Services\DeckService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HandController extends Controller
{
    /**
     * Allows a player to lock their hand, after moving their cards.
     */
    public function lock(Request $request, GameUser $gameUser): RedirectResponse
    {
        $validated = $request->validate([
            'cards' => ['required', 'array', 'size:6'],
            'cards.*' => ['required', 'string'],
        ]);

        // todo: change this when finished doing eveyrthing full circle
        // just don't want to change routem odel binding yet til i know for certain
        // that's how it'll pan out
        // or just lookup and deny if record exists
        $hand = Hand::latest()->get()->first();

        (new DeckService($gameUser->game))
            ->lockHand($validated['cards'], $gameUser, $hand);

        // todo: use redis ttl to disable lock button
        return back();
    }
}
