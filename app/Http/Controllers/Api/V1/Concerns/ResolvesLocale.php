<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Concerns;

use Illuminate\Http\Request;

/** 3.6: ?locale= or Accept-Language, limited to the supported locales, falling back to en. */
trait ResolvesLocale
{
    protected function locale(Request $request): string
    {
        $supported = (array) config('app.supported_locales', ['en']);
        $asked = $request->query('locale');

        if (is_string($asked) && in_array($asked, $supported, true)) {
            return $asked;
        }

        $preferred = $request->getPreferredLanguage($supported);

        return is_string($preferred) && in_array($preferred, $supported, true) ? $preferred : 'en';
    }
}
