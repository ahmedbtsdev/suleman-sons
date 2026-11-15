<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Jobs\RecordRedirectHit;
use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * 10.4: serves the admin-managed redirects before routing (global middleware, so paths that no longer
 * match any route still redirect). GET/HEAD only; the admin, API, Livewire and asset paths are never
 * redirected. The map is cached; the hit counter is updated by a queued job.
 */
final class HandleRedirects
{
    private const SKIP = ['admin', 'api', 'livewire', 'filament', 'storage', 'site', 'build', 'up'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = Redirect::normalize('/'.$request->path());
        $first = explode('/', ltrim($path, '/'))[0];
        if (in_array($first, self::SKIP, true) || in_array($first, [config('ss.admin_path', 'admin')], true)) {
            return $next($request);
        }

        try {
            $map = Redirect::map();
        } catch (Throwable) {
            return $next($request); // table missing (fresh install): never break the site
        }

        $hit = $map['exact'][$path] ?? null;
        $suffix = '';
        if ($hit === null) {
            foreach ($map['prefix'] as $from => $candidate) {
                if ($path === $from || str_starts_with($path, rtrim($from, '/').'/')) {
                    $hit = $candidate;
                    $suffix = substr($path, strlen(rtrim($from, '/')));
                    break;
                }
            }
        }

        if ($hit === null) {
            return $next($request);
        }

        RecordRedirectHit::dispatch($hit['id']);

        if ($hit['code'] === 410) {
            abort(410);
        }

        $target = $hit['to'].($suffix !== '' ? $suffix : '');
        $query = $request->getQueryString();
        if ($hit['query'] && $query !== null && $query !== '') {
            $target .= (str_contains($target, '?') ? '&' : '?').$query;
        }

        return redirect()->to(str_starts_with($target, '/') ? url($target) : $target, $hit['code']);
    }
}
