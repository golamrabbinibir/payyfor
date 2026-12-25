<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Entry;
use App\Models\FundRequest;
use App\Models\PaymentProof;
use App\Support\Billing;
use App\Support\Feed;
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
        $all = Entry::where('status', '!=', 'refund')->get();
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
        $money = ['client' => self::money($users->where('role', 'client')), 'vendor' => self::money($users->where('role', 'vendor'))];

        // Dollars sold on each of the last 14 days, oldest first.
        $byDay = $all->groupBy(fn (Entry $e) => $e->entry_date->toDateString());
        $days = collect(range(13, 0))->map(fn (int $back) => $today->copy()->subDays($back))
            ->map(fn ($day) => ['day' => $day, 'dollars' => (int) ($byDay->get($day->toDateString())?->sum('dollar_cents') ?? 0)]);

        return view('admin.dashboard', [
            'days' => $days,
            'waiting' => FundRequest::pending()->count(),
            'approvals' => PaymentProof::pending()->count(),
            'cards' => $cards,
            'total' => $this->summary($all),
            'previousRate' => $this->summary($all->filter(fn (Entry $e) => $e->entry_date->format('Y-m') === $previous))['rate'],
            'money' => $money,
            'refunds' => Entry::where('status', 'refund')->count(),
            'unrated' => $all->filter(fn (Entry $e) => $e->buyTotal() === null)->count(),
            'clientsWithDue' => $money['client']['rows']->filter(fn (array $row) => $row['totals']['due'] > 0)->count(),
            'entries' => Entry::with('client', 'vendor')->latest('id')->limit(10)->get(),
        ]);
    }

    /** Bill, paid and due of a group of customers or suppliers, biggest due first. */
    public static function money(Collection $users): array
    {
        $rows = $users->map(fn (User $user) => ['user' => $user, 'totals' => $user->totals()])
            ->sortByDesc(fn (array $row) => $row['totals']['due'])->values();

        return [
            'rows' => $rows,
            'billed' => (int) $rows->sum(fn (array $row) => $row['totals']['billed']),
            'paid' => (int) $rows->sum(fn (array $row) => $row['totals']['paid']),
            // One person's advance does not reduce what others owe.
            'due' => (int) $rows->sum(fn (array $row) => max(0, $row['totals']['due'])),
        ];
    }

    /** Totals for a set of sales. Profit is kept in a separate system, not here. */
    private function summary(Collection $entries): array
    {
        $dollars = (int) $entries->sum('dollar_cents');
        $sales = (int) $entries->sum(fn (Entry $e) => $e->sellTotal());

        return [
            'count' => $entries->count(),
            'dollars' => $dollars,
            'sales' => $sales,
            // Weighted average selling rate in poisha per dollar.
            'rate' => $dollars ? intdiv($sales * 100 + intdiv($dollars, 2), $dollars) : 0,
        ];
    }

    /** Client and vendor portal. Every query starts from the signed-in user. */
    public function portal(Request $request)
    {
        $user = $request->user();

        $isClient = $user->role === 'client';

        $bills = Billing::bills($user);

        return view('portal.index', [
            'page' => $request->route('page', 'home'),
            'bills' => $bills,
            'feed' => $isClient ? Feed::for($user, $bills) : collect(),
            'dueDollars' => $isClient ? Billing::dueDollars($bills) : 0,
            'made' => $isClient ? collect() : \App\Models\ClientBill::where('client_id', $user->id)->latest('id')->get(),
            'checking' => $isClient ? PaymentProof::pending()->where('client_id', $user->id)->get()->pluck('entry_ids')->flatten()->all() : [],
            'proofs' => $isClient ? PaymentProof::where('client_id', $user->id)->with('bank')->latest('id')->limit(30)->get() : collect(),
            'banks' => $isClient ? BankAccount::orderBy('bank_name')->get()->keyBy('id') : collect(),
            'requests' => $isClient ? FundRequest::where('client_id', $user->id)->latest('id')->limit(15)->get() : collect(),
            // Ad accounts already funded for this customer, id => latest name.
            'accounts' => $isClient ? $user->entries()->latest('id')->get()->unique('ad_account_id')->pluck('ad_account_name', 'ad_account_id') : collect(),
            'totals' => $user->totals(),
            'entries' => $user->entries()->latest('entry_date')->latest('id')->paginate(25),
            'payments' => $user->ledgerPayments()->latest('paid_on')->latest('id')->get(),
        ]);
    }
}
