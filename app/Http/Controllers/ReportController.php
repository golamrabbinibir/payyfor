<?php

namespace App\Http\Controllers;

use App\Models\CostItem;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Support\Money;

/** Loss and profit: what each top-up sold for against what it cost us. Admin only. */
class ReportController extends Controller
{
    /** The last six months as cards, and the full working of the chosen one. */
    public function index(Request $request)
    {
        // Part of Treasury, so whoever has the Treasury opens it with the same PIN.
        if ($request->user()->allows('treasury') && ! TreasuryController::isOpen($request)) {
            return redirect()->route('admin.treasury');
        }

        $chosen = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month')) ? $request->query('month') : today()->format('Y-m');
        $checked = DB::table('checked_months')->pluck('month')->flip();
        $months = collect(range(0, 5))->map(fn (int $back) => today()->startOfMonth()->subMonths($back)->format('Y-m'));

        return view('admin.profit', [
            'chosen' => $chosen,
            'report' => self::month($chosen),
            'months' => $months->mapWithKeys(fn (string $m) => [$m => self::month($m)]),
            'checked' => $checked,
        ]);
    }

    public static function month(string $month): array
    {
        $from = Carbon::createFromFormat('Y-m-d', "$month-01")->startOfDay();
        $to = $from->copy()->endOfMonth();
        $entries = Entry::where('status', '!=', 'refund')
            ->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)->get();
        $items = CostItem::whereDate('spent_on', '>=', $from)->whereDate('spent_on', '<=', $to)->orderBy('spent_on')->orderBy('id')->get();
        $costed = $entries->filter(fn (Entry $e) => $e->buyTotal() !== null);
        $withUsdt = $costed->filter(fn (Entry $e) => $e->usdt_rate !== null);

        $sum = self::sum($entries);
        $dollars = (int) $costed->sum('dollar_cents');
        $per = fn (int $poisha) => $dollars ? intdiv($poisha * 100 + intdiv($dollars, 2), $dollars) : 0;
        $usdt = (int) $withUsdt->sum(fn (Entry $e) => $e->buyUsdt());
        $byType = collect(CostItem::TYPES)->map(fn ($label, $type) => (int) $items->where('type', $type)->sum('amount'));
        $costs = $byType['salary'] + $byType['expense'] + $byType['subscription'];

        return $sum + [
            'month' => $month,
            'label' => $from->format('F Y'),
            'costedDollars' => $dollars,
            'usdtTotal' => $usdt,
            'usdtPrice' => $usdt ? intdiv((int) $withUsdt->sum(fn (Entry $e) => $e->buyTotal()) * 100 + intdiv($usdt, 2), $usdt) : 0,
            'buyRate' => $per($sum['cost']),
            'sellRate' => $per($sum['sales']),
            'items' => $items,
            'byType' => $byType,
            'costs' => $costs,
            'final' => $sum['profit'] + $byType['income'] - $costs,
            'earned' => $sum['profit'] + $byType['income'],
        ];
    }

    public function storeItem(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(CostItem::TYPES))],
            'title' => 'required|string|max:150',
            'amount' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/', 'numeric', 'gt:0'],
            'spent_on' => 'required|date',
        ]);
        $data['amount'] = Money::toMinor($data['amount']);
        CostItem::create($data);
        $month = substr($data['spent_on'], 0, 7);
        // A changed month has to be checked again.
        DB::table('checked_months')->where('month', $month)->delete();

        return redirect()->route('admin.report', ['month' => $month])->with('ok', 'Saved.');
    }

    public function destroyItem(CostItem $item)
    {
        $month = $item->spent_on->format('Y-m');
        $item->delete();
        DB::table('checked_months')->where('month', $month)->delete();

        return redirect()->route('admin.report', ['month' => $month])->with('ok', 'Removed.');
    }

    public function check(Request $request)
    {
        $month = $request->validate(['month' => ['required', 'date_format:Y-m']])['month'];
        DB::table('checked_months')->updateOrInsert(['month' => $month], ['created_at' => now(), 'updated_at' => now()]);

        return redirect()->route('admin.report', ['month' => $month])->with('ok', 'Marked as checked.');
    }

    public function details(Request $request)
    {
        // Part of Treasury, so whoever has the Treasury opens it with the same PIN.
        if ($request->user()->allows('treasury') && ! TreasuryController::isOpen($request)) {
            return redirect()->route('admin.treasury');
        }

        $filter = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'client_id' => 'nullable|integer',
            'vendor_id' => 'nullable|integer',
        ]) + ['from' => today()->startOfMonth()->toDateString(), 'to' => today()->toDateString(), 'client_id' => null, 'vendor_id' => null];

        $entries = Entry::with('client', 'vendor')->where('status', '!=', 'refund')
            ->when($filter['from'], fn ($q, $day) => $q->whereDate('entry_date', '>=', $day))
            ->when($filter['to'], fn ($q, $day) => $q->whereDate('entry_date', '<=', $day))
            ->when($filter['client_id'], fn ($q, $id) => $q->where('client_id', $id))
            ->when($filter['vendor_id'], fn ($q, $id) => $q->where('vendor_id', $id))
            ->latest('entry_date')->latest('id')->get();

        return view('admin.report', [
            'filter' => $filter,
            'entries' => $entries,
            'total' => self::sum($entries),
            'byClient' => $entries->groupBy('client_id')->map(fn ($rows) => ['name' => $rows->first()->client->name] + self::sum($rows))->sortByDesc('profit'),
            'byVendor' => $entries->groupBy('vendor_id')->map(fn ($rows) => ['name' => $rows->first()->vendor->name] + self::sum($rows))->sortByDesc('profit'),
            'clients' => User::where('role', 'client')->orderBy('name')->get(),
            'vendors' => User::where('role', 'vendor')->orderBy('name')->get(),
        ]);
    }

    /** Top-ups with no cost yet are left out of sales and profit alike, so profit is never overstated. */
    private static function sum(Collection $entries): array
    {
        $costed = $entries->filter(fn (Entry $e) => $e->buyTotal() !== null);
        $sales = (int) $costed->sum(fn (Entry $e) => $e->sellTotal());
        $cost = (int) $costed->sum(fn (Entry $e) => $e->buyTotal());

        return [
            'count' => $entries->count(),
            'dollars' => (int) $entries->sum('dollar_cents'),
            'usdt' => (int) $entries->sum(fn (Entry $e) => $e->buyUsdt() ?? 0),
            'sales' => $sales,
            'cost' => $cost,
            'profit' => $sales - $cost,
            'pending' => $entries->count() - $costed->count(),
        ];
    }
}
