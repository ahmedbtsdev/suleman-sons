<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/** 10.4: counts a redirect hit off the request path (the middleware only dispatches this job). */
class RecordRedirectHit implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $redirectId) {}

    public function handle(): void
    {
        DB::table('redirects')->where('id', $this->redirectId)->update([
            'hits' => DB::raw('hits + 1'),
            'last_hit_at' => now(),
        ]);
    }
}
