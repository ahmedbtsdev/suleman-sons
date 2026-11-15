<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Seo\NotFoundLogger;
use Illuminate\Foundation\Bus\Dispatchable;
use Throwable;

/**
 * 10.4: records one 404 hit. The exception handler defers it until after the response is sent
 * (NotFoundLogger::capture), so the upsert never runs on the request path. It never throws: a missing
 * table on a fresh install must not break the 404 page.
 */
final class RecordNotFound
{
    use Dispatchable;

    public function __construct(public string $path, public ?string $referrer = null, public ?string $userAgent = null) {}

    public function handle(): void
    {
        try {
            NotFoundLogger::record($this->path, $this->referrer, $this->userAgent);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
