<?php

namespace App\Services;

use App\Enums\Rank;
use App\Enums\Suit;
use App\Events\Game\DealBoard;
use App\Events\GameUser\Hand;
use App\Models\Game;
use App\ValueObjects\Card;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Redis;

class DeckService
{
    /** @var list<string> */
    private array $rows;

    public function __construct(
        protected readonly Game $game
    ) {
        $this->rows = ['bottom', 'middle', 'top'];
    }

    /**
     * Builds the deck using enums for Rank & Case
     * basically a safer version of looping within a loop
     *
     * @return Collection<int, Card>
     */
    public function build(): Collection
    {
        $deck = collect(Rank::cases())
            ->crossJoin(collect(Suit::cases()))
            /** @param array{0: Rank, 1: Suit} $pair */
            // @phpstan-ignore argument.type
            ->map(fn (array $pair) => new Card($pair[0], $pair[1]));

        return $deck;
    }

    /**
     * Deal the cards per player in the game
     * - take the seats w/ids from redis
     * - build & shuffle the deck
     * - filter by filled seats, then map cards to players, taking the top 6 cards each time
     * - loop over the seats, set the card shorthands in redis
     */
    public function deal(): void
    {
        $seats = collect(Redis::hgetall("game_seats:{$this->game->code}"));
        $deck = $this->build()->shuffle();

        // seated players & their cards
        $seats = $seats->filter(fn ($gameUserId) => filled($gameUserId))
            ->map(fn ($gameUserId) => [
                'gameUserId' => $gameUserId,
                'cards' => $deck->splice(0, 6)->values(),
            ]);

        // adding cards to each game user hash
        foreach ($seats as $seat) {
            $gameUserId = $seat['gameUserId'];
            $cards = $seat['cards'];

            Redis::hmset("game_user:{$gameUserId}", [
                'bottom_card_1' => $cards[0]->shorthand,
                'bottom_card_2' => $cards[1]->shorthand,
                'middle_card_1' => $cards[2]->shorthand,
                'middle_card_2' => $cards[3]->shorthand,
                'top_card_1' => $cards[4]->shorthand,
                'top_card_2' => $cards[5]->shorthand,
            ]);

            event(new Hand($gameUserId, $cards->pluck('shorthand')->toArray()));
        }

        $board = [];

        foreach ($this->rows as $row) {
            $cards = $deck->splice(0, 5);

            Redis::hmset("$row:{$this->game->code}", [
                'flop_1' => $cards[0]->shorthand,
                'flop_2' => $cards[1]->shorthand,
                'flop_3' => $cards[2]->shorthand,
                'turn' => $cards[3]->shorthand,
                'river' => $cards[4]->shorthand,
            ]);

            $board[] = [$row => $cards->pluck('shorthand')->toArray()];
        }
        // @phpstan-ignore argument.type
        event(new DealBoard($this->game, $board));
    }

    /**
     * Locks the player's hand in the order they've set.
     *
     * @param  array<string>  $cards,
     * @param  string  $gameUserId,
     */
    public function lockHand($cards, $gameUserId): void
    {
        Redis::hmset("game_user:{$gameUserId}",
            array_merge($cards, ['hand_locked' => true]
            ));

        $hand = [];

        foreach ($this->rows as $row) {
            $pairs[$row] = [
                $cards["{$row}_card_1"],
                $cards["{$row}_card_2"],
            ];

            $hand[] = $this->calcHand(collect($pairs[$row]), $row);
        }
    }

    /**
     * Calculate a player's hand, for a given row.
     * - build a deck
     * - filter by player hand to retrieve card objects
     * - filter by given row to retrieve card object
     *
     * - evaluate potential hands out of the 7 cards, ordered in asc
     *
     * @param  Collection<int, Card>  $cards
     * @param  string  $row,
     */
    private function calcHand($cards, $row): string
    {
        $deck = $this->build();

        $handCards = $deck->filter(fn (Card $card) => $cards->contains($card->shorthand));
        $hand = '';
        $row = collect(Redis::hgetall("{$row}:{$this->game->code}"));
        $rowCards = $deck->filter(fn (Card $card) => $row->contains($card->shorthand));

        $cards = $handCards->merge($rowCards)->sortBy(fn (Card $card) => $card->rank->value);

        /* at this stage, array of card shorthands from redis
           has been converted into an ordered array of card objects */

        $flush = $cards->groupBy(fn (Card $card) => $card->suit->name)
            ->first(fn ($group) => $group->count() >= 5);

        $straight = $this->straightCards($cards);

        if ($flush && ! $straight->isEmpty()) {
            if ($flush->last()->rank === Rank::Ace && $straight->last() === Rank::Ace->value) {
                $hand = 'royal flush';
            } else {
                $hand = 'straight flush';
            }
        } elseif ($flush) {
            $hand = 'flush';
        } elseif (! $straight->isEmpty()) {
            $hand = 'straight';
        }

        $groups = $cards->groupBy(fn (Card $card) => $card->rank->value)
            ->sortByDesc(fn ($group) => $group->count())->values();

        if ($groups[0]->count() === 4) {
            $hand = 'quads';
            $kicker = $this->kickers($cards, $groups[0]);

        } elseif ($groups[0]->count() === 3 && $groups[1]->count() === 2) {
            $hand = 'full house';

        } elseif ($groups[0]->count() === 3) {
            $hand = 'trips';
            $kicker = $this->kickers($cards, $groups[0]);

        } elseif ($groups[0]->count() === 2 && $groups[1]->count() === 2) {
            $hand = 'two pair';
            $kicker = $this->kickers($cards, $groups[0]->merge($groups[1]));

        } elseif ($groups[0]->count() === 2) {
            $hand = 'pair';
            $kicker = $this->kickers($cards, $groups[0]);
        } else {
            $hand = 'high card';

        }

        return $hand;
    }

    /**
     * Check if given cards are a straight.
     *
     * @param  Collection<int, Card>  $cards
     * @return Collection<int, int>
     */
    private function straightCards(Collection $cards): Collection
    {
        $cardValues = $cards->map(fn (Card $card) => $card->rank->value);

        // if there is an ace, push a 1 so it can play low
        if ($cardValues->contains(14)) {
            $cardValues->unshift(1);
        }

        // taking last from first with a 5 slide will play highest straight
        $straightValues = $cardValues->unique()->sort()->values()
            ->sliding(5)
            ->last(fn ($window) => $window->last() - $window->first() === 4);

        return $straightValues ?? collect();
    }

    /**
     * Calculate kickers for hands that don't use five cards.
     *
     * @param  Collection<int, Card>  $cards
     * @param  Collection<int, Card>  $groups  - the grouped cards used in the hand.
     * @return Collection<int, Card>
     */
    private function kickers(Collection $cards, Collection $groups): Collection
    {
        $kickers = $cards->reject(fn (Card $card) => $groups->contains($card))
            ->sortByDesc(fn (Card $card) => $card->rank->value)->values();

        return $kickers->take(5 - $groups->count());
    }
}
