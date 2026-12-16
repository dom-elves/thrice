//models
export interface User {
    id: number;
    name: string;
}

export interface Game {
    id: number;
    name: string;
    private: boolean;
    code: string;
    started: boolean;
    hands: number;
    gameUsers: Array<GameUser>;
}

export interface GameUser {
    id: number;
    user_id: number;
    name: string;
    in_game: boolean;
    start_balance: number;
}

export interface Seat {
    game_id: number;
    // might change this to game user
    user_id: number;
    in_game: boolean;
    start_balance: number;
    name: string;
}

export interface PageProps {
    [key: string]: unknown;
    game: Game;
    user: User;
    gameUser?: GameUser;
    gameUserCards?: Array<string>;
    seats: Array<Seat>;
}

// dt0
export interface PlayerHand {
    gameUserId: string;
    handRank: string;
    cards: Array<Card>
}

// events
export interface DealBoard {
    board: Array<Row>;
}

export interface HandDealt {
    cards: Array<string>;
}

export interface BroadcastResults {
    results: RowResult;
}

export interface Sit {
    message: string;
}

export interface Stand {
    message: string;
}

// misc
export interface Row {
    row: Array<string>;
}

export interface Card {
    rank: string;
    suit: string;
}

export interface RowPosition {
    message: string;
    cards: Card[];
}

export interface RowResult {
    bottom: RowPosition;
    middle: RowPosition;
    top: RowPosition;
}

