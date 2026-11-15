<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Seo\Hreflang;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 10.7: sets the app locale for the /{locale}/... public route group (routes/site-phase2.php). A locale
 * that is not supported (or the default one used as a prefix) is a 404.
 */
final class SetPublicLocale
{
    public function handle(Request $request, Closure $next, string $locale = ''): Response
    {
        if (! in_array($locale, Hreflang::prefixedLocales(), true)) {
            abort(404);
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
