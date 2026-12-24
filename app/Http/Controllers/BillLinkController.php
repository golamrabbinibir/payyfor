<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Billing;
use Illuminate\Support\Str;

/**
 * A bill that opens without signing in, for whoever the admin sends the link to.
 * Read only, and never more than that one account's own side of each sale.
 */
class BillLinkController extends Controller
{
    public function show(string $token)
    {
        $user = User::where('bill_token', $token)->where('role', '!=', 'admin')->where('active', true)->firstOrFail();
        $client = $user->role === 'client';

        return response()->view('bill', [
            'user' => $user,
            'totals' => $user->totals(),
            'bills' => $client ? Billing::bills($user)->reverse() : null,
            'entries' => $client ? null : $user->entries()->where('status', '!=', 'refund')->latest('entry_date')->latest('id')->get(),
            'payments' => $user->ledgerPayments()->latest('paid_on')->latest('id')->get(),
        ])->withHeaders([
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /** Makes a link, or replaces it so the old one stops working. */
    public function create(User $user)
    {
        abort_if($user->isAdmin(), 404);
        $user->forceFill(['bill_token' => Str::random(48)])->save();

        return redirect()->route('admin.users.show', $user)->with('ok', 'Bill link is ready. Copy it and send it.');
    }

    public function destroy(User $user)
    {
        abort_if($user->isAdmin(), 404);
        $user->forceFill(['bill_token' => null])->save();

        return redirect()->route('admin.users.show', $user)->with('ok', 'Bill link turned off.');
    }
}
