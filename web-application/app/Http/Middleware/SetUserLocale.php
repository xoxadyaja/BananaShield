<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetUserLocale
{
    public function handle(Request $request, Closure $next)
    {
        $candidates = [
            $request->user()?->preferred_language,
            $request->session()->get('locale'),
            $request->cookie('bananashield_locale'),
        ];

        app()->setLocale('en');
        foreach ($candidates as $locale) {
            if (in_array($locale, ['en', 'tl', 'ceb'], true)) {
                app()->setLocale($locale);
                break;
            }
        }

        return $next($request);
    }
}
