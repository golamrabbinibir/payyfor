<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Signs out disabled accounts and holds new accounts on the password page. */
class AccountReady
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user->active) {
            $back = $user->loginUrl();
            Auth::logout();
            $request->session()->invalidate();

            return redirect($back)->withErrors(['email' => 'This account is disabled.']);
        }

        if ($user->must_change_password && ! $request->routeIs('password.*', 'logout')) {
            return redirect()->route('password.edit');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
