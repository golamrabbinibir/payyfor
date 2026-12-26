<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The customer and supplier doors of the public site. The team counts as a visitor there,
 * so browsing the website never drops them into the admin panel.
 */
class Visitor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        return $user && ! $user->isAdmin() ? redirect('/home') : $next($request);
    }
}
