<?php

namespace App\Http\Controllers;

use App\Support\Push;
use App\Mail\TopupNotice;
use App\Models\Entry;
use App\Models\FundRequest;
use App\Models\User;
use App\Support\Money;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class EntryController extends Controller
{
    private const AMOUNT = 'regex:/^\d{1,7}(\.\d{1,2})?$/';
    private const RATE = 'regex:/^\d{1,4}(\.\d{1,2})?$/';
    private const USDT = 'regex:/^\d{1,3}(\.\d{1,4})?$/';

    public function index(Request $request)
    {
        $filter = $this->filter($request);
        $entries = $this->filtered($filter)->paginate(25)->withQueryString();

        $all = Entry::with('client', 'vendor', 'creator')->latest('entry_date')->latest('id')->get();
        $live = $all->where('status', '!=', 'refund');
        $rated = $live->filter(fn (Entry $e) => $e->buyTotal() !== null);
        $ratedDollars = (int) $rated->sum('dollar_cents');
        $group = fn ($rows) => [
            'first' => $rows->first(),
            'count' => $rows->count(),
            'dollars' => (int) $rows->sum('dollar_cents'),
        ];

        $key = (string) $request->query('card');
        $cardRows = $key === '' ? collect() : $all->filter(fn (Entry $e) => hash_equals(Entry::cardKey($e->card_number), $key))->values();
        $open = $request->query('open') ? $all->firstWhere('id', (int) $request->query('open')) : null;
        $edit = $request->query('edit') ? $all->firstWhere('id', (int) $request->query('edit')) : null;

        // "Add funds with this card" arrives as ?add=1&usecard=<key>.
        $useKey = (string) $request->query('usecard');
        $prefill = $useKey === '' ? null : $all->first(fn (Entry $e) => hash_equals(Entry::cardKey($e->card_number), $useKey));

        // "Add funds" on a customer's request arrives as ?add=1&request=<id>.
        $asked = $request->query('request') ? FundRequest::pending()->find((int) $request->query('request')) : null;

        return view('admin.entries', $this->formData() + [
            'asked' => $asked,
            // What this customer and ad account had last time, to save typing.
            'last' => $asked ? $all->where('client_id', $asked->client_id)->sortByDesc('id')->sortByDesc(fn (Entry $e) => $e->ad_account_id === $asked->ad_account_id)->first() : null,
            'entries' => $entries,
            'filter' => $filter,
            'open' => $open,
            'edit' => $edit,
            'cardRows' => $cardRows,
            'prefill' => $prefill,
            'counts' => [
                'all' => $all->count(),
                'done' => $all->where('status', 'done')->count(),
                'refund' => $all->where('status', 'refund')->count(),
                'norate' => $all->filter(fn (Entry $e) => $e->buyTotal() === null)->count(),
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

    public function report(Request $request)
    {
        $filter = $this->filter($request);

        return view('admin.print.report', ['entries' => $this->filtered($filter)->get(), 'filter' => $filter]);
    }

    public function pdf(Entry $entry)
    {
        $image = null;
        $path = $entry->receipt_path;
        if ($path && Storage::disk('local')->exists($path) && preg_match('/\.(jpe?g|png)$/i', $path)) {
            $mime = str_ends_with(strtolower($path), '.png') ? 'image/png' : 'image/jpeg';
            $image = "data:$mime;base64," . base64_encode(Storage::disk('local')->get($path));
        }

        return view('admin.print.topup', ['entry' => $entry->load('client', 'vendor', 'creator'), 'image' => $image]);
    }

    private function filter(Request $request): array
    {
        return [
            'tab' => (string) $request->query('tab', 'all'),
            'period' => (string) $request->query('period', 'all'),
            'bm' => (string) $request->query('bm'),
            'q' => trim((string) $request->query('q')),
        ];
    }

    private function filtered(array $filter)
    {
        $q = $filter['q'];
        $month = today()->startOfMonth();

        return Entry::with('client', 'vendor', 'creator')
            ->when(in_array($filter['tab'], Entry::STATUSES, true), fn ($query) => $query->where('status', $filter['tab']))
            ->when($filter['tab'] === 'norate', fn ($query) => $query->withoutCost())
            ->when($filter['period'] === 'today', fn ($query) => $query->whereDate('entry_date', today()))
            ->when($filter['period'] === 'month', fn ($query) => $query->whereDate('entry_date', '>=', $month))
            ->when($filter['period'] === 'last', fn ($query) => $query
                ->whereDate('entry_date', '>=', $month->copy()->subMonth())
                ->whereDate('entry_date', '<', $month))
            ->when($filter['bm'] !== '', fn ($query) => $query->where('bm_name', $filter['bm']))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('reference', 'like', "%$q%")
                ->orWhere('txn_id', 'like', "%$q%")
                ->orWhere('ad_account_name', 'like', "%$q%")
                ->orWhere('ad_account_id', 'like', "%$q%")
                ->orWhere('bm_id', 'like', "%$q%")
                ->orWhere('card_last4', substr(preg_replace('/\s+/', '', $q), -4))
                ->orWhereHas('vendor', fn ($v) => $v->where('name', 'like', "%$q%"))
                ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%$q%"))))
            ->latest('entry_date')->latest('id');
    }

    public function receipt(Entry $entry)
    {
        abort_unless($entry->receipt_path && Storage::disk('local')->exists($entry->receipt_path), 404);

        return Storage::disk('local')->response($entry->receipt_path);
    }

    public function create()
    {
        return redirect()->route('admin.entries.index', ['add' => 1]);
    }

    public function edit(Entry $entry)
    {
        return redirect()->route('admin.entries.index', ['edit' => $entry->id]);
    }

    public function store(Request $request)
    {
        do {
            $reference = Str::upper(Str::random(10));
        } while (Entry::withTrashed()->where('reference', $reference)->exists());

        $entry = Entry::create($this->data($request) + ['reference' => $reference, 'created_by' => $request->user()->id]);
        if ($request->filled('request_id') && $entry->status !== 'refund') {
            FundRequest::pending()->whereKey((int) $request->input('request_id'))->where('client_id', $entry->client_id)
                ->update(['status' => 'done', 'entry_id' => $entry->id]);
        }

        return redirect()->route('admin.entries.index')->with('ok', "Entry {$entry->number()} saved." . $this->notify($entry));
    }

    /** Mails the client and the vendor. A mail failure never loses the entry. */
    private function notify(Entry $entry): string
    {
        if ($entry->status === 'refund') {
            return '';
        }
        $dollars = Money::usd($entry->dollar_cents);
        Push::send($entry->client, 'New top-up', "$dollars added to {$entry->ad_account_name} · " . Money::taka($entry->sellTotal()), route('portal.funds'));
        // Nothing about the customer or our rate goes to the supplier.
        Push::send($entry->vendor, 'New purchase', "$dollars on your card ····{$entry->card_last4}", route('portal.funds'));
        $sent = [];
        $failed = [];
        foreach (['client' => $entry->client, 'vendor' => $entry->vendor] as $audience => $user) {
            if (! $user->active || ! $user->hasLogin()) {
                continue;
            }
            try {
                Mail::to($user->email)->send(new TopupNotice($entry, $audience));
                $sent[] = User::roleWord($audience);
            } catch (Throwable $e) {
                report($e);
                $failed[] = User::roleWord($audience);
            }
        }
        if (config('mail.default') === 'log') {
            return ' Email is not set up yet, so nothing was delivered.';
        }

        return ($sent ? ' Mailed the ' . implode(' and ', $sent) . '.' : '')
            . ($failed ? ' Mail to the ' . implode(' and ', $failed) . ' failed.' : '');
    }

    public function update(Request $request, Entry $entry)
    {
        $data = $this->data($request);
        if ($data['usdt_rate'] !== $entry->usdt_rate) {
            $data['supplier_rate_at'] = null;
        }
        $entry->update($data);

        return redirect()->route('admin.entries.index', ['open' => $entry->id])->with('ok', "Entry {$entry->number()} updated.");
    }

    public function rate(Request $request, Entry $entry)
    {
        $data = $request->validate([
            'usdt_rate' => ['required', self::USDT, 'numeric', 'gt:0'],
            'usdt_bdt' => ['nullable', self::RATE, 'numeric', 'gt:0'],
        ]);
        $entry->update([
            'usdt_rate' => Money::toRate($data['usdt_rate']),
            'usdt_bdt' => filled($data['usdt_bdt'] ?? null) ? Money::toMinor($data['usdt_bdt']) : null,
            'buy_rate' => null,
            'supplier_rate_at' => null,
        ]);

        return back()->with('ok', "Supplier rate saved for {$entry->number()}.");
    }

    /** A supplier the owner has allowed fills in a rate that is still empty. A saved rate is ours to change. */
    public function supplierRate(Request $request, int $id)
    {
        $vendor = $request->user();
        abort_unless($vendor->can_rate, 403);
        $entry = $vendor->entries()->awaitingRate()->findOrFail($id);
        $data = $request->validate(['usdt_rate' => ['required', self::USDT, 'numeric', 'gt:0']]);
        $entry->update(['usdt_rate' => Money::toRate($data['usdt_rate']), 'supplier_rate_at' => now()]);
        foreach (User::where('role', 'admin')->get()->filter->isOwner() as $owner) {
            Push::send($owner, 'Supplier set a rate', "{$vendor->name}: {$data['usdt_rate']} USDT for " . Money::usd($entry->dollar_cents), route('admin.entries.index', ['open' => $entry->id]));
        }

        return back()->with('ok', "Rate saved for {$entry->number()}.");
    }

    public function destroy(Entry $entry)
    {
        $entry->delete();

        return redirect()->route('admin.entries.index')->with('ok', "Entry {$entry->number()} deleted.");
    }

    /** Lists for the form. Ad accounts and cards are learned from earlier entries. */
    private function formData(): array
    {
        $history = Entry::with('client')->latest('id')->get();

        return [
            'clients' => User::where('role', 'client')->orderBy('name')->get(),
            'vendors' => User::where('role', 'vendor')->orderBy('name')->get(),
            'accounts' => $history->unique('ad_account_id')->mapWithKeys(fn (Entry $e) => [
                Entry::accountLabel($e->ad_account_id, $e->ad_account_name, $e->client?->name)
                    => $e->only('ad_account_name', 'ad_account_id', 'bm_name', 'bm_id', 'client_id'),
            ]),
            // Dollars added to each ad account so far, refunds left out.
            'accountTotals' => $history->groupBy('ad_account_id')->map(
                fn ($rows) => Money::usd((int) $rows->where('status', '!=', 'refund')->sum('dollar_cents'))
            ),
            'usedCards' => ! request()->user()->allows('cards') ? collect() : $history->groupBy('card_number')->map(fn ($rows) => [
                'count' => $rows->count(),
                'dollars' => Money::usd((int) $rows->where('status', '!=', 'refund')->sum('dollar_cents')),
                'vendor' => $rows->first()->vendor_id,
            ]),
        ];
    }

    private function data(Request $request): array
    {
        // Someone who cannot see the number leaves the box empty to keep it as it is.
        if (! $request->user()->allows('cards') && blank($request->input('card_number')) && $request->route('entry')) {
            $request->merge(['card_number' => $request->route('entry')->card_number]);
        }
        $this->readAccount($request);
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
            'usdt_rate' => ['nullable', self::USDT, 'numeric', 'gt:0'],
            'usdt_bdt' => ['nullable', self::RATE, 'numeric', 'gt:0'],
            'sell_rate' => ['required', self::RATE, 'numeric', 'gt:0'],
            'fee_percent' => ['nullable', 'required_if_accepted:has_fee', 'regex:/^\d{1,2}(\.\d{1,2})?$/', 'numeric', 'gt:0'],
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
        $data['usdt_rate'] = filled($data['usdt_rate'] ?? null) ? Money::toRate($data['usdt_rate']) : null;
        $data['usdt_bdt'] = filled($data['usdt_bdt'] ?? null) ? Money::toMinor($data['usdt_bdt']) : null;
        // An older taka rate is replaced as soon as a USDT rate is given.
        if ($data['usdt_rate'] !== null) {
            $data['buy_rate'] = null;
        }
        $charged = $request->boolean('has_fee');
        $data['fee_rate'] = $charged ? Money::toMinor($data['fee_percent']) : null;
        $data['fee_hidden'] = $charged && $request->boolean('fee_hidden');
        unset($data['fee_percent']);
        $data['card_last4'] = substr($data['card_number'], -4);
        unset($data['dollars']);

        return $data;
    }

    /**
     * The form has one box for the ad account, holding a name or an ID. A known
     * account keeps its saved name, ID and Business Manager; anything else is new.
     */
    private function readAccount(Request $request): void
    {
        $text = trim((string) $request->input('account'));
        if ($text === '') {
            return;
        }
        $client = (int) $request->input('client_id');
        // The entry being edited comes first, then this client's latest ones.
        $known = Entry::with('client')->latest('id')->get()->sortByDesc(fn (Entry $e) => $e->client_id === $client);
        if ($current = $request->route('entry')) {
            $known->prepend($current);
        }
        if ($asked = FundRequest::pending()->find((int) $request->input('request_id'))) {
            $known->push($asked);
        }

        $same = fn (?string $value) => mb_strtolower((string) $value) === mb_strtolower($text);
        $found = $known->first(fn ($row) => Entry::accountLabel($row->ad_account_id, $row->ad_account_name, $row->client?->name) === $text)
            ?? $known->first(fn ($row) => $row->client_id === $client && ($same($row->ad_account_id) || $same($row->ad_account_name)));

        $request->merge([
            'ad_account_name' => $found->ad_account_name ?? $text,
            'ad_account_id' => $found->ad_account_id ?? mb_substr($text, 0, 40),
            'bm_name' => $found->bm_name ?? null,
            'bm_id' => $found->bm_id ?? null,
        ]);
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
