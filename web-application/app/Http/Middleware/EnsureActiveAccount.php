<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || $user->canLogIn()) {
            return $next($request);
        }

        $message = $user->isArchived()
            ? 'This account has been archived. Login access has been revoked; please contact BananaShield support.'
            : 'This account is inactive. Please contact BananaShield support.';

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
