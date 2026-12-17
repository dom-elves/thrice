<?php

namespace App\Services;

use App\DTOs\PlayerHand;
use App\Enums\HandRank;
use App\Enums\Rank;
use App\Enums\Suit;
use App\Events\Game\DealBoard;
use App\Events\Game\HandOver;
use App\Events\GameUser\HandDealt;
use App\Jobs\StoreHand;
use App\Models\Game;
use App\Models\GameUser;
use App\Models\Hand;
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

        $currentHand = Hand::latest()->first();

        // adding cards to each game user hash
        foreach ($seats as $seat) {
            $gameUserId = $seat['gameUserId'];

            $cards = [
                'bottom_card_1' => $seat['cards'][0]->shorthand,
                'bottom_card_2' => $seat['cards'][1]->shorthand,
                'middle_card_1' => $seat['cards'][2]->shorthand,
                'middle_card_2' => $seat['cards'][3]->shorthand,
                'top_card_1' => $seat['cards'][4]->shorthand,
                'top_card_2' => $seat['cards'][5]->shorthand,
            ];

            Redis::hmset("game_user:{$gameUserId}", $cards);
            dd($cards, $gameUserId, $currentHand->id);
            StoreHand::dispatch($cards, $gameUserId, $currentHand->id);

            event(new HandDealt($gameUserId, $cards));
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
     * Uses game seat ids to check other user's hand_locked status.
     * - grab seats & relative game user ids
     * - start a pipe
     * - get the hand_locked value of each id
     * - execute to see if they are locked or not
     * - locked returns a '1', not locked returns a '0', use strict comparison to filter,
     * - as an empty seat returns false.
     * - finally, filter out false (empty) seats and see if everyone is locked
     * - calc winner if so
     *
     * @param  array<string>  $cards,
     * @param  GameUser  $gameUser,
     * @param  Hand  $hand,
     */
    public function lockHand($playedCards, $gameUser, $hand): void
    {
        Redis::hmset("game_user:{$gameUser->id}",
            array_merge($playedCards, ['hand_locked' => true]
            ));

        // todo: improve this card setup
        $cards = Redis::hmget("game_user:{$gameUser->id}", [
            'bottom_card_1',
            'bottom_card_2',
            'middle_card_1',
            'middle_card_2',
            'top_card_1',
            'top_card_2',
        ]);

        $lockedCards = [
            'bottom_card_1' => $cards[0],
            'bottom_card_2' => $cards[1],
            'middle_card_1' => $cards[2],
            'middle_card_2' => $cards[3],
            'top_card_1' => $cards[4],
            'top_card_2' => $cards[5],
        ];

        StoreHand::dispatch($lockedCards, $gameUser->id, $hand->id);

        $seats = Redis::hgetall("game_seats:{$gameUser->game->code}");
        $pipe = Redis::pipeline();

        foreach ($seats as $seat => $guid) {
            $pipe->hGet("game_user:{$guid}", 'hand_locked');
        }

        $results = $pipe->exec();

        $occupiedSeats = array_filter($results, fn ($r) => $r !== false);
        $lockedSeats = array_filter($occupiedSeats, fn ($s) => $s === '1');

        if ($occupiedSeats === $lockedSeats) {
            event(new HandOver($hand));
        }
    }

    /**
     * Calculate a player's hand, for a given row.
     *
     * @param  Collection<int, string>  $cards
     * @param  string  $row,
     * @return array<string, mixed> $hand
     */
    public function calcHand($cards, $row): array
    {
        /**
         * - build a deck
         * - create hand of card objects from shorthands in redis
         * - create row of card objects from shorthand in redis
         * - combine the two for 7 playable cards to evaluate a hand from
         */
        $deck = $this->build();
        $cards = collect($cards)->flatMap(
            fn (string $json) => array_values(json_decode($json, true) ?? [])
        );

        $handCards = $deck->filter(fn (Card $card) => $cards->contains($card->shorthand));
        $row = collect(Redis::hgetall("{$row}:{$this->game->code}"));
        $rowCards = $deck->filter(fn (Card $card) => $row->contains($card->shorthand));

        $cards = $handCards->merge($rowCards)->sortBy(fn (Card $card) => $card->rank->value);

        /**
         * - at this stage, we have 7 cards sorted by ascending rank value
         * - check for flush
         * - check for straight
         */
        $flush = $cards->groupBy(fn (Card $card) => $card->suit->name)
            ->first(fn ($group) => $group->count() >= 5);

        $straight = $this->straightCards($cards);

        $groups = $cards->groupBy(fn (Card $card) => $card->rank->value)
            ->sortByDesc(fn ($group) => $group->count())->values();

        // royal flush
        if ($flush && $straight->last()?->rank->value === Rank::Ace->value) {
            return $hand = [
                'hand_rank' => HandRank::RoyalFlush,
                'cards' => $cards->take(-5),
            ];
        }

        // straight flush
        if ($flush && $straight->isNotEmpty()) {
            return $hand = [
                'hand_rank' => HandRank::StraightFlush,
                'cards' => $flush->take(-5),
            ];
        }
        // quads
        if ($groups[0]->count() === 4) {
            $kicker = $this->kickers($cards, $groups[0]);

            return $hand = [
                'hand_rank' => HandRank::Quads,
                'cards' => $groups[0]->merge($kicker),
            ];
        }

        // house
        if ($groups[0]->count() === 3 && $groups[1]->count() === 2) {
            return $hand = [
                'hand_rank' => HandRank::House,
                'cards' => $groups[0]->merge($groups[1]),
            ];
        }

        // flush
        if ($flush) {
            return $hand = [
                'hand_rank' => HandRank::Flush,
                'cards' => $flush->take(-5),
            ];
        }

        // straight
        if ($straight->isNotEmpty()) {
            return $hand = [
                'hand_rank' => HandRank::Straight,
                'cards' => $straight->take(-5),
            ];
        }

        // trips
        if ($groups[0]->count() === 3) {
            $kicker = $this->kickers($cards, $groups[0]);

            return $hand = [
                'hand_rank' => HandRank::Trips,
                'cards' => $groups[0]->merge($kicker),
            ];
        }

        // two pair
        if ($groups[0]->count() === 2 && $groups[1]->count() === 2) {
            $kicker = $this->kickers($cards, $groups[0]->merge($groups[1]));

            return $hand = [
                'hand_rank' => HandRank::TwoPair,
                'cards' => $groups[0]->merge($groups[1])->merge($kicker),
            ];
        }

        // pair
        if ($groups[0]->count() === 2) {
            $kicker = $this->kickers($cards, $groups[0]);

            return $hand = [
                'hand_rank' => HandRank::Pair,
                'cards' => $groups[0]->merge($kicker),
            ];
        }

        // high card
        return $hand = [
            'hand_rank' => HandRank::HighCard,
            'cards' => $cards->take(-5),
        ];
    }

    /**
     * Check if given cards are a straight.
     *
     * @param  Collection<int, Card>  $cards
     * @return Collection<int, Card>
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

        if ($straightValues === null) {
            return collect();
        }

        // map values back into cards
        return $straightValues->map(fn (int $value) => $cards->first(
            fn (Card $card) => $card->rank->value === ($value === 1 ? 14 : $value)
        ))->values();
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

    /**
     * Calculate winner.
     *
     * - group the hands by rank & sortByDesc so highest rank is first
     * - the top group is hands with the same rank
     * - so if there's only 1, return that as a DTO (the winning hand)
     * - otherwise, compare the kickers within the hands
     *
     * @param  Collection <int, PlayerHand>  $hands
     */
    public function calcWinner($hands): PlayerHand
    {
        $groups = $hands
            ->sortByDesc(fn (PlayerHand $hand) => $hand->handRank)
            ->groupBy(fn (PlayerHand $hand) => $hand->handRank);

        $winners = $groups->first();

        if ($winners->count() > 1) {
            $splitWinner = $this->calcSplit($winners, $winners[0]->handRank);

            if ($splitWinner != null) {
                return $splitWinner[0];
            }
        }

        return $winners->first();
    }

    /**
     * Calculate tiebreaker.
     *
     * @param  Collection<int, PlayerHand>  $hands
     * @param  HandRank  $handRank
     * @return Collection<int, PlayerHand>
     */
    private function calcSplit($hands, $handRank): Collection
    {
        switch ($handRank) {
            // royal flush is the only hand that can properly be split without having to check kickers
            case HandRank::RoyalFlush:
                return $hands;
                // kickers for these must be checked as hands are returned in ascending order
                // e.g. a king high flush, check the king first
            case HandRank::StraightFlush:
            case HandRank::Flush:
            case HandRank::Straight:
            case HandRank::HighCard:
                return $hands->sort(function (PlayerHand $left, PlayerHand $right) {
                    $leftCards = $left->cards->values();
                    $rightCards = $right->cards->values();

                    for ($i = min($leftCards->count(), $rightCards->count()) - 1; $i >= 0; $i--) {
                        $comparison = $rightCards[$i]->rank->value <=> $leftCards[$i]->rank->value;

                        if ($comparison !== 0) {
                            return $comparison;
                        }
                    }

                    return 0;
                });
                // as quads and house are grouped
                // check the value of the first group (a quad or trip)
                // then for quads the second group is just 1 kicker
                // and for house, it's the pair
                // same logic, but technically a different comparison
            case HandRank::Quads:
            case HandRank::House:
                $hands->sort(function (PlayerHand $left, PlayerHand $right) {
                    $leftCards = $left->cards;
                    $rightCards = $right->cards;
                    // dd($leftCards->first()->rank->value, $rightCards->first()->rank->value);
                    $comparison = $leftCards->first()->rank->value <=> $rightCards->first()->rank->value;

                    if ($comparison === 0) {
                        $comparison = $leftCards->last()->rank->value <=> $rightCards->last()->rank->value;
                    }

                    return $comparison;
                });
                // same principle as quads
                // but as non-pairs will be in desc order, check $i[3] before 4
            case HandRank::Trips:
                return $hands->sort(function (PlayerHand $left, PlayerHand $right) {
                    $leftCards = $left->cards;
                    $rightCards = $right->cards;

                    $comparison = $leftCards->first()->rank->value <=> $rightCards->first()->rank->value;

                    if ($comparison === 0) {
                        $comparison = $leftCards[3]->rank->value <=> $rightCards[3]->rank->value;

                        if ($comparison === 0) {
                            $comparison = $leftCards->last()->rank->value <=> $rightCards->last()->rank->value;
                        }
                    }

                    return $comparison;
                });
                // similar to house, just the 2nd grouping will be at a different index
            case HandRank::TwoPair:
                return $hands->sort(function (PlayerHand $left, PlayerHand $right) {
                    $leftCards = $left->cards;
                    $rightCards = $right->cards;

                    $comparison = $leftCards->first()->rank->value <=> $rightCards->first()->rank->value;

                    if ($comparison === 0) {
                        $comparison = $leftCards[2]->rank->value <=> $rightCards[2]->rank->value;

                        if ($comparison === 0) {
                            $comparison = $leftCards->last()->rank->value <=> $rightCards->last()->rank->value;
                        }
                    }

                    return $comparison;
                });
                // so again, if the pair is the same
                // start checking indexes as they are desc
                // so a hand of [7, 7, K, 10, 2], will check the pair, then the King
            case HandRank::Pair:
                return $hands->sort(function (PlayerHand $left, PlayerHand $right) {
                    $leftCards = $left->cards;
                    $rightCards = $right->cards;

                    $comparison = $leftCards->first()->rank->value <=> $rightCards->first()->rank->value;

                    if ($comparison === 0) {
                        $comparison = $leftCards[2]->rank->value <=> $rightCards[2]->rank->value;

                        if ($comparison === 0) {
                            $comparison = $leftCards[3]->rank->value <=> $rightCards[3]->rank->value;

                            if ($comparison === 0) {
                                $comparison = $leftCards[4]->rank->value <=> $rightCards[4]->rank->value;
                            }
                        }
                    }

                    return $comparison;
                });
        }
    }
}
