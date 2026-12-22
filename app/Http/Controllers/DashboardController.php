<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function home(Request $request)
    {
        return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'portal');
    }

    public function admin()
    {
        $all = Entry::where('status', '!=', 'cancelled')->get();
        $today = today();

        $periods = [
            'Today' => [$today, $today],
            'Yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()],
            'This month' => [$today->copy()->startOfMonth(), $today],
            'Last 30 days' => [$today->copy()->subDays(29), $today],
        ];
        $cards = [];
        foreach ($periods as $label => [$from, $to]) {
            $cards[$label] = $this->summary($all->filter(
                fn (Entry $e) => $e->entry_date->toDateString() >= $from->toDateString()
                    && $e->entry_date->toDateString() <= $to->toDateString()
            ));
        }

        $previous = $today->copy()->subMonthNoOverflow()->format('Y-m');
        $users = User::whereIn('role', ['client', 'vendor'])->get();
        $due = ['client' => 0, 'vendor' => 0];
        $clientsWithDue = 0;
        foreach ($users as $user) {
            $amount = $user->totals()['due'];
            $due[$user->role] += $amount;
            if ($user->role === 'client' && $amount > 0) {
                $clientsWithDue++;
            }
        }

        return view('admin.dashboard', [
            'cards' => $cards,
            'total' => $this->summary($all),
            'previousRate' => $this->summary($all->filter(fn (Entry $e) => $e->entry_date->format('Y-m') === $previous))['rate'],
            'due' => $due,
            'clients' => $users->where('role', 'client'),
            'vendors' => $users->where('role', 'vendor'),
            'pending' => $all->where('status', 'pending')->count(),
            'unrated' => $all->whereNull('buy_rate')->count(),
            'clientsWithDue' => $clientsWithDue,
            'entries' => Entry::with('client', 'vendor')->latest('id')->limit(10)->get(),
        ]);
    }

    /** Totals for a set of sales. Cost and profit cover only sales with a buying rate. */
    private function summary(Collection $entries): array
    {
        $dollars = (int) $entries->sum('dollar_cents');
        $sales = (int) $entries->sum(fn (Entry $e) => $e->sellTotal());
        $rated = $entries->whereNotNull('buy_rate');
        $cost = (int) $rated->sum(fn (Entry $e) => $e->buyTotal());

        return [
            'count' => $entries->count(),
            'dollars' => $dollars,
            'sales' => $sales,
            'cost' => $cost,
            'profit' => (int) $rated->sum(fn (Entry $e) => $e->sellTotal()) - $cost,
            // Weighted average selling rate in poisha per dollar.
            'rate' => $dollars ? intdiv($sales * 100 + intdiv($dollars, 2), $dollars) : 0,
        ];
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
