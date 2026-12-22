<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\User;
use App\Support\Money;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EntryController extends Controller
{
    private const AMOUNT = 'regex:/^\d{1,7}(\.\d{1,2})?$/';
    private const RATE = 'regex:/^\d{1,4}(\.\d{1,2})?$/';

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $entries = Entry::with('client', 'vendor')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('reference', 'like', "%$q%")
                ->orWhere('ad_account_name', 'like', "%$q%")
                ->orWhere('ad_account_id', 'like', "%$q%")
                ->orWhere('card_last4', $q)
                ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%$q%"))))
            ->latest('entry_date')->latest('id')
            ->paginate(25)->withQueryString();

        return view('admin.entries', compact('entries', 'q'));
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

        return back()->with('ok', "Entry {$entry->reference} deleted.");
    }

    private function form(Entry $entry)
    {
        return view('admin.entry-form', [
            'entry' => $entry,
            'clients' => User::where('role', 'client')->orderBy('name')->get(),
            'vendors' => User::where('role', 'vendor')->orderBy('name')->get(),
        ]);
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
        ]);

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
