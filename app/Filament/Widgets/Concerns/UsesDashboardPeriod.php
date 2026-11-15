<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Concerns;

use App\Models\User;
use App\Support\Dashboard\Period;
use Closure;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Shared by the dashboard widgets (BACKEND-PLAN 11): the period from the dashboard filter form, a 60 s
 * cache whose key includes the widget, the user id and the period, and permission checks.
 */
trait UsesDashboardPeriod
{
    use InteractsWithPageFilters;

    public const CACHE_SECONDS = 60;

    protected function period(): Period
    {
        return Period::fromFilters($this->pageFilters);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    protected function cached(string $name, Closure $callback): mixed
    {
        return Cache::remember(self::dashboardCacheKey(static::class, $name, $this->period()), self::CACHE_SECONDS, $callback);
    }

    public static function dashboardCacheKey(string $widget, string $name, Period $period): string
    {
        return 'dash:'.class_basename($widget).':'.$name.':u'.(Auth::id() ?? 0).':'.$period->key();
    }

    protected static function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    protected static function userCan(string $permission): bool
    {
        return self::currentUser()?->can($permission) ?? false;
    }
}
