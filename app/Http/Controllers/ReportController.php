<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Loss and profit: what each top-up sold for against what it cost us. Admin only. */
class ReportController extends Controller
{
    public function index(Request $request)
    {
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
