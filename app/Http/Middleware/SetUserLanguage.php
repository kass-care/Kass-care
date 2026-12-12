<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/** Shows the app in the language the signed-in person chose. */
class SetUserLanguage
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->user()?->locale;
        App::setLocale($locale && array_key_exists($locale, config('languages', [])) ? $locale : config('app.fallback_locale', 'en'));

        return $next($request);
    }
}
