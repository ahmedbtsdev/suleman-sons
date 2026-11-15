<?php

declare(strict_types=1);

namespace App\Http\Middleware\Api;

use App\Services\Content\ContentVersion;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 12.3 HTTP caching for GET content endpoints: Cache-Control public with stale-while-revalidate,
 * ETag "v{n}-{hash}" and 304 on a matching If-None-Match. Usage: ->middleware('api.cache:300').
 * Non-GET requests and non-200 responses are left untouched.
 */
final class ApiCacheHeaders
{
    public function handle(Request $request, Closure $next, string $maxAge = '300', string $swr = '86400'): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (! $request->isMethodCacheable() || $response->getStatusCode() !== 200) {
            return $response;
        }

        $etag = '"v'.ContentVersion::current().'-'.substr(hash('sha256', (string) $response->getContent()), 0, 16).'"';
        $response->headers->set('Cache-Control', 'public, max-age='.(int) $maxAge.', stale-while-revalidate='.(int) $swr);
        $response->headers->set('ETag', $etag);

        $ifNoneMatch = array_map('trim', explode(',', (string) $request->headers->get('If-None-Match', '')));
        if (in_array($etag, $ifNoneMatch, true) || in_array('W/'.$etag, $ifNoneMatch, true)) {
            $response->setNotModified();
        }

        return $response;
    }
}
