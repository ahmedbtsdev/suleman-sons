<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Cms\ContentOverlay;
use App\Cms\HomeViewModel;
use App\Http\Controllers\Controller;
use App\Services\Content\ContentVersion;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/** GET / (13.7). Published content only, cached per content version and locale. */
class HomeController extends Controller
{
    public function show(): Response
    {
        $locale = app()->getLocale();
        $key = 'site:home:'.ContentVersion::current().':'.$locale;

        $html = config('ss.cache_pages', true)
            ? Cache::remember($key, now()->addDay(), fn (): string => self::render(ContentOverlay::none()))
            : self::render(ContentOverlay::none());

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public static function render(ContentOverlay $overlay, bool $preview = false): string
    {
        $vm = new HomeViewModel($overlay, app()->getLocale());

        return view('site.home', ['vm' => $vm, 'preview' => $preview])->render();
    }
}
