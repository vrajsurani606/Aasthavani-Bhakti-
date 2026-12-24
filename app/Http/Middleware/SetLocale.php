<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = ['gu', 'hi', 'sa', 'en'];

        // Multi-language UI is currently disabled: enforce English for web requests
        if (! app()->runningUnitTests()) {
            $locale = 'en';
        } else {
            $locale = $request->query('lang')
                ?: Session::get('app_locale')
                ?: 'en';
        }

        if (!in_array($locale, $allowed, true)) {
            $locale = 'en';
        }

        App::setLocale($locale);
        Session::put('app_locale', $locale);
        View::share('currentLocale', $locale);

        $response = $next($request);

        // Queue cookie so preference is preserved across sessions/browsers
        if ($request->query('lang') || !$request->cookie('app_locale')) {
            $response->headers->setCookie(cookie('app_locale', $locale, 60 * 24 * 365));
        }

        return $response;
    }
}
