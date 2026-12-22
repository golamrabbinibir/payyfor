<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function home(Request $request)
    {
        return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'portal');
    }

    public function admin()
    {
        $sum = ['dollars' => 0, 'clientDue' => 0, 'vendorDue' => 0, 'profit' => 0, 'unrated' => 0];

        foreach (Entry::where('status', '!=', 'cancelled')->get() as $entry) {
            $sum['dollars'] += $entry->dollar_cents;
            if ($entry->buy_rate === null) {
                $sum['unrated']++;
            } else {
                $sum['profit'] += $entry->sellTotal() - $entry->buyTotal();
            }
        }

        foreach (User::whereIn('role', ['client', 'vendor'])->get() as $user) {
            $sum[$user->role . 'Due'] += $user->totals()['due'];
        }

        return view('admin.dashboard', [
            'sum' => $sum,
            'entries' => Entry::with('client', 'vendor')->latest('id')->limit(10)->get(),
        ]);
    }

    /** Client and vendor portal. Every query starts from the signed-in user. */
    public function portal(Request $request)
    {
        $user = $request->user();

        return view('portal.index', [
            'totals' => $user->totals(),
            'entries' => $user->entries()->latest('entry_date')->latest('id')->paginate(25),
            'payments' => $user->payments()->latest('paid_on')->latest('id')->get(),
        ]);
    }
}
