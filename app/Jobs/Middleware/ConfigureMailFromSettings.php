<?php

declare(strict_types=1);

namespace App\Jobs\Middleware;

use App\Services\Mail\MailConfigurator;
use Closure;

/** Job middleware (9.2): re-applies MailSettings at the start of every queued mail job. */
final class ConfigureMailFromSettings
{
    public function handle(object $job, Closure $next): mixed
    {
        app(MailConfigurator::class)->apply();

        return $next($job);
    }
}
