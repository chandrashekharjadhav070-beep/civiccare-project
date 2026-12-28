<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocaleMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('civiccare_locale', $request->cookie('civiccare_locale', 'en'));
        if (!in_array($locale, ['en', 'mr'], true)) {
            $locale = 'en';
        }
        App::setLocale($locale);
        return $next($request);
    }
}
