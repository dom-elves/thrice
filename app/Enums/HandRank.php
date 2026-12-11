<?php

namespace App\Enums;

enum HandRank: string
{
    case HighCard = 'High Card';
    case Pair = 'Pair';
    case TwoPair = 'Two Pair';
    case Trips = 'Trips';
    case Straight = 'Straight';
    case Flush = 'Flush';
    case House = 'House';
    case Quads = 'Quads';
    case StraightFlush = 'Straight Flush';
    case RoyalFlush = 'Royal Flush';

    public function rank(): int
    {
        return match ($this) {
            self::HighCard => 1,
            self::Pair => 2,
            self::TwoPair => 3,
            self::Trips => 4,
            self::Straight => 5,
            self::Flush => 6,
            self::House => 7,
            self::Quads => 8,
            self::StraightFlush => 9,
            self::RoyalFlush => 10,
        };
    }
}
