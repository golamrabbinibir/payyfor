<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Keeps team members to the parts they were given. A page that is not listed
 * here is for the owner only, so a new page is closed until someone opens it.
 */
class TeamAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // Their own things (password, profile, sign out) are never locked. Only the business pages are.
        if (! $user?->isAdmin() || $user->isOwner() || ! $request->routeIs('admin.*', 'invoices.*', 'proofs.*')) {
            return $next($request);
        }

        $needs = $this->needs($request);

        if ($needs !== null && collect($needs)->contains(fn (string $part) => $user->allows($part))) {
            return $next($request);
        }

        if ($request->routeIs('admin.dashboard')) {
            $first = $user->firstPage();

            return $first ? redirect($first) : response()->view('admin.no-access');
        }

        abort(403, 'You do not have access to this part.');
    }

    /** Any one of these opens the page. Null means owner only. */
    private function needs(Request $request): ?array
    {
        $name = (string) $request->route()?->getName();

        if (str_starts_with($name, 'admin.users.')) {
            // The list page is named by {role}; the others carry the account itself.
            $role = $request->route('user')?->role ?? $request->route('role');

            return ['client' => ['clients'], 'vendor' => ['vendors']][$role] ?? null;
        }

        foreach ([
            'admin.dashboard' => ['dashboard'],
            'admin.entries.' => ['entries'],
            'admin.report' => ['report'],
            'admin.treasury' => ['treasury'],
            'admin.requests.' => ['requests'],
            'admin.approvals.' => ['approvals'],
            'admin.banks.' => ['banks'],
            'admin.chat.' => ['chat'],
            'admin.payments.' => ['payments'],
            'invoices.topup' => ['entries', 'clients'],
            'invoices.payment' => ['payments', 'clients'],
            'proofs.file' => ['approvals'],
        ] as $start => $parts) {
            if (str_starts_with($name, $start)) {
                return $parts;
            }
        }

        return null;
    }
}
