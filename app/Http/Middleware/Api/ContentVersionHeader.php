<?php

declare(strict_types=1);

namespace App\Http\Middleware\Api;

use App\Services\Content\ContentVersion;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** 12.1: every API response carries X-Content-Version: {n}. */
final class ContentVersionHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('X-Content-Version', (string) ContentVersion::current());

        return $response;
    }
}
