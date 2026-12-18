<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uses the language the user picked in Settings, kept in the "locale"
 * cookie. Without a valid cookie the app keeps config('app.locale').
 */
class HandleLocale
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('locale');

        if (is_string($locale) && array_key_exists($locale, self::supported())) {
            App::setLocale($locale);
        }

        return $next($request);
    }

    /**
     * Language codes the app has translations for, with each language's
     * name written in that language.
     *
     * @return array<string, string>
     */
    public static function supported(): array
    {
        /** @var array<string, string> $locales */
        $locales = config('app.locales', []);

        return $locales;
    }
}
