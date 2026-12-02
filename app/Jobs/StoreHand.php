<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class StoreHand implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     *
     * @param  array<mixed>  $hand
     */
    public function __construct(
        public array $hand,
        public string $row,
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // dd($this->hand);
    }
}
