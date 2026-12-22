<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\User;
use App\Support\Money;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EntryController extends Controller
{
    private const AMOUNT = 'regex:/^\d{1,7}(\.\d{1,2})?$/';
    private const RATE = 'regex:/^\d{1,4}(\.\d{1,2})?$/';

    public function index(Request $request)
    {
        $filter = [
            'tab' => (string) $request->query('tab', 'all'),
            'period' => (string) $request->query('period', 'all'),
            'bm' => (string) $request->query('bm'),
            'q' => trim((string) $request->query('q')),
        ];
        $q = $filter['q'];
        $month = today()->startOfMonth();

        $entries = Entry::with('client', 'vendor', 'creator')
            ->when(in_array($filter['tab'], Entry::STATUSES, true), fn ($query) => $query->where('status', $filter['tab']))
            ->when($filter['tab'] === 'norate', fn ($query) => $query->whereNull('buy_rate'))
            ->when($filter['period'] === 'today', fn ($query) => $query->whereDate('entry_date', today()))
            ->when($filter['period'] === 'month', fn ($query) => $query->whereDate('entry_date', '>=', $month))
            ->when($filter['period'] === 'last', fn ($query) => $query
                ->whereDate('entry_date', '>=', $month->copy()->subMonth())
                ->whereDate('entry_date', '<', $month))
            ->when($filter['bm'] !== '', fn ($query) => $query->where('bm_name', $filter['bm']))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('reference', 'like', "%$q%")
                ->orWhere('ad_account_name', 'like', "%$q%")
                ->orWhere('ad_account_id', 'like', "%$q%")
                ->orWhere('bm_id', 'like', "%$q%")
                ->orWhere('card_last4', substr(preg_replace('/\s+/', '', $q), -4))
                ->orWhereHas('vendor', fn ($v) => $v->where('name', 'like', "%$q%"))
                ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%$q%"))))
            ->latest('entry_date')->latest('id')
            ->paginate(25)->withQueryString();

        $all = Entry::with('vendor')->latest('entry_date')->latest('id')->get();
        $live = $all->where('status', '!=', 'refund');
        $rated = $live->whereNotNull('buy_rate');
        $ratedDollars = (int) $rated->sum('dollar_cents');
        $group = fn ($rows) => [
            'first' => $rows->first(),
            'count' => $rows->count(),
            'dollars' => (int) $rows->sum('dollar_cents'),
        ];

        return view('admin.entries', $this->formData() + [
            'entries' => $entries,
            'filter' => $filter,
            'counts' => [
                'all' => $all->count(),
                'done' => $all->where('status', 'done')->count(),
                'pending' => $all->where('status', 'pending')->count(),
                'refund' => $all->where('status', 'refund')->count(),
                'norate' => $all->whereNull('buy_rate')->count(),
            ],
            'stats' => [
                'dollars' => (int) $live->sum('dollar_cents'),
                'topups' => $live->count(),
                'accounts' => $live->unique('ad_account_id')->count(),
                'rate' => $ratedDollars
                    ? intdiv((int) $rated->sum(fn (Entry $e) => $e->buyTotal()) * 100 + intdiv($ratedDollars, 2), $ratedDollars)
                    : 0,
            ],
            'bms' => $all->pluck('bm_name')->filter()->unique()->sort()->values(),
            'cards' => $live->groupBy('card_number')->map($group)->values(),
            'byAccount' => $live->groupBy('ad_account_id')->map($group)->values(),
            'vendorList' => User::where('role', 'vendor')->orderBy('name')->get()->map(fn (User $v) => [
                'user' => $v,
                'cards' => $live->where('vendor_id', $v->id)->unique('card_number')->count(),
                'dollars' => (int) $live->where('vendor_id', $v->id)->sum('dollar_cents'),
            ]),
        ]);
    }

    public function receipt(Entry $entry)
    {
        abort_unless($entry->receipt_path && Storage::disk('local')->exists($entry->receipt_path), 404);

        return Storage::disk('local')->response($entry->receipt_path);
    }

    public function create()
    {
        return $this->form(new Entry(['entry_date' => now(), 'status' => 'done']));
    }

    public function edit(Entry $entry)
    {
        return $this->form($entry);
    }

    public function store(Request $request)
    {
        do {
            $reference = Str::upper(Str::random(10));
        } while (Entry::withTrashed()->where('reference', $reference)->exists());

        Entry::create($this->data($request) + ['reference' => $reference, 'created_by' => $request->user()->id]);

        return redirect()->route('admin.entries.index')->with('ok', "Entry $reference saved.");
    }

    public function update(Request $request, Entry $entry)
    {
        $entry->update($this->data($request));

        return redirect()->route('admin.entries.index')->with('ok', "Entry {$entry->reference} updated.");
    }

    public function rate(Request $request, Entry $entry)
    {
        $data = $request->validate(['buy_rate' => ['required', self::RATE]]);
        $entry->update(['buy_rate' => Money::toMinor($data['buy_rate'])]);

        return back()->with('ok', "Buying rate saved for {$entry->reference}.");
    }

    public function destroy(Entry $entry)
    {
        $entry->delete();

        return redirect()->route('admin.entries.index')->with('ok', "Entry {$entry->reference} deleted.");
    }

    private function form(Entry $entry)
    {
        return view('admin.entry-form', $this->formData() + ['entry' => $entry]);
    }

    /** Lists for the form. Ad accounts and cards are learned from earlier entries. */
    private function formData(): array
    {
        $history = Entry::latest('id')->get();

        return [
            'clients' => User::where('role', 'client')->orderBy('name')->get(),
            'vendors' => User::where('role', 'vendor')->orderBy('name')->get(),
            'accounts' => $history->unique('ad_account_id')->mapWithKeys(fn (Entry $e) => [
                "{$e->ad_account_name} - {$e->ad_account_id}" => $e->only('ad_account_name', 'ad_account_id', 'bm_name', 'bm_id', 'client_id'),
            ]),
            'usedCards' => $history->groupBy('card_number')->map(fn ($rows) => [
                'count' => $rows->count(),
                'dollars' => Money::usd((int) $rows->sum('dollar_cents')),
                'vendor' => $rows->first()->vendor_id,
            ]),
        ];
    }

    private function data(Request $request): array
    {
        $request->merge(['card_number' => preg_replace('/[\s-]+/', '', (string) $request->input('card_number'))]);

        $data = $request->validate([
            'entry_date' => 'required|date',
            'client_id' => ['required', Rule::exists('users', 'id')->where('role', 'client')],
            'vendor_id' => ['required', Rule::exists('users', 'id')->where('role', 'vendor')],
            'ad_account_name' => 'required|string|max:190',
            'ad_account_id' => 'required|string|max:40',
            'bm_name' => 'nullable|string|max:190',
            'bm_id' => 'nullable|string|max:40',
            'dollars' => ['required', self::AMOUNT, 'numeric', 'gt:0'],
            'card_number' => ['required', 'digits_between:13,19', function (string $attribute, mixed $value, Closure $fail) {
                if (! self::luhn((string) $value)) {
                    $fail('The card number is not valid. Check the digits.');
                }
            }],
            'buy_rate' => ['nullable', self::RATE],
            'sell_rate' => ['required', self::RATE, 'numeric', 'gt:0'],
            'status' => ['required', Rule::in(Entry::STATUSES)],
            'note' => 'nullable|string|max:500',
            'txn_id' => 'nullable|string|max:80',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:8192',
        ]);

        unset($data['receipt']);
        if ($request->hasFile('receipt')) {
            // Private disk: only the admin route can serve it.
            $data['receipt_path'] = $request->file('receipt')->store('receipts', 'local');
        }

        $data['dollar_cents'] = Money::toMinor($data['dollars']);
        $data['sell_rate'] = Money::toMinor($data['sell_rate']);
        $data['buy_rate'] = filled($data['buy_rate'] ?? null) ? Money::toMinor($data['buy_rate']) : null;
        $data['card_last4'] = substr($data['card_number'], -4);
        unset($data['dollars']);

        return $data;
    }

    private static function luhn(string $number): bool
    {
        $sum = 0;
        foreach (str_split(strrev($number)) as $i => $digit) {
            $n = (int) $digit * ($i % 2 ? 2 : 1);
            $sum += $n > 9 ? $n - 9 : $n;
        }

        return $sum % 10 === 0;
    }
}
