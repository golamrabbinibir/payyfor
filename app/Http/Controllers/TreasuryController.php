<?php

namespace App\Http\Controllers;

use App\Models\TreasuryMove;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** How much money the business has. Admin only, and behind the admin's own PIN. */
class TreasuryController extends Controller
{
    private const KEY = 'treasury_open_at';
    private const MINUTES = 15;

    public function index(Request $request)
    {
        if (! self::isOpen($request)) {
            return view('admin.treasury-lock', ['hasPin' => (bool) $request->user()->treasury_pin]);
        }

        return view('admin.treasury', self::figures());
    }

    /** First visit, or a forgotten PIN: the account password proves who is asking. */
    public function setPin(Request $request)
    {
        $data = $request->validate([
            'password' => 'required|current_password',
            'pin' => 'required|digits_between:4,8|confirmed',
        ]);
        $request->user()->forceFill(['treasury_pin' => Hash::make($data['pin'])])->save();
        $request->session()->put(self::KEY, now()->timestamp);

        return redirect()->route('admin.treasury')->with('ok', 'PIN saved.');
    }

    public function open(Request $request)
    {
        $pin = (string) $request->input('pin');
        if (! $request->user()->treasury_pin || ! Hash::check($pin, $request->user()->treasury_pin)) {
            throw ValidationException::withMessages(['pin' => 'That PIN is not right.']);
        }
        $request->session()->put(self::KEY, now()->timestamp);

        return redirect()->route('admin.treasury');
    }

    public function lock(Request $request)
    {
        $request->session()->forget(self::KEY);

        return redirect()->route('admin.treasury');
    }

    public function store(Request $request)
    {
        abort_unless(self::isOpen($request), 403);
        $data = $request->validate([
            'type' => ['required', Rule::in(['start', 'add', 'withdraw'])],
            'amount' => ['required', 'regex:/^\d{1,11}(\.\d{1,2})?$/', 'numeric', 'gt:0'],
            'moved_on' => 'required|date|before_or_equal:today',
            'note' => 'nullable|string|max:200',
        ]);
        $data['amount'] = Money::toMinor($data['amount']);
        // There is only ever one opening total.
        if ($data['type'] === 'start') {
            TreasuryMove::where('type', 'start')->delete();
        }
        TreasuryMove::create($data);

        return redirect()->route('admin.treasury')->with('ok', 'Saved.');
    }

    public function destroy(Request $request, TreasuryMove $move)
    {
        abort_unless(self::isOpen($request), 403);
        $move->delete();

        return redirect()->route('admin.treasury')->with('ok', 'Removed.');
    }

    public static function isOpen(Request $request): bool
    {
        $since = $request->session()->get(self::KEY);

        return $since && now()->timestamp - $since < self::MINUTES * 60;
    }

    /**
     * Treasury = opening total + the final result of every finished month since then
     * + money added - withdrawals. The running month is shown but not yet counted.
     */
    private static function figures(): array
    {
        $start = TreasuryMove::where('type', 'start')->first();
        $moves = TreasuryMove::where('type', '!=', 'start')->latest('moved_on')->latest('id')->get();
        if ($start) {
            $moves = $moves->filter(fn (TreasuryMove $m) => $m->moved_on->gte($start->moved_on))->values();
        }
        $current = today()->startOfMonth();
        $first = $start ? $start->moved_on->copy()->startOfMonth() : $current->copy()->subMonths(5);
        $first = $first->lt($current->copy()->subMonths(23)) ? $current->copy()->subMonths(23) : $first;
        $checked = DB::table('checked_months')->pluck('month')->flip();

        $months = collect();
        for ($m = $first->copy(); $m->lte($current); $m->addMonth()) {
            $key = $m->format('Y-m');
            $report = ReportController::month($key);
            $in = $moves->filter(fn (TreasuryMove $x) => $x->type === 'add' && $x->moved_on->format('Y-m') === $key)->sum('amount');
            $out = $moves->filter(fn (TreasuryMove $x) => $x->type === 'withdraw' && $x->moved_on->format('Y-m') === $key)->sum('amount');
            $months->put($key, $report + [
                'short' => $m->format('M'),
                'finished' => $m->lt($current),
                'added' => (int) $in,
                'withdrawn' => (int) $out,
                'checked' => $checked->has($key),
            ]);
        }

        $running = (int) ($start?->amount ?? 0);
        $months = $months->map(function (array $m) use (&$running) {
            $running += ($m['finished'] ? $m['final'] : 0) + $m['added'] - $m['withdrawn'];

            return $m + ['balance' => $running];
        });

        $finished = $months->where('finished', true);
        $earned = (int) $finished->sum('earned');
        $result = (int) $finished->sum('final');

        return [
            'start' => $start,
            'moves' => $moves,
            'months' => $months,
            'now' => $running,
            'result' => $result,
            'earned' => $earned,
            'withdrawn' => (int) $months->sum('withdrawn'),
            'added' => (int) $months->sum('added'),
            'kept' => $earned > 0 ? (int) round($result * 100 / $earned) : 0,
            'byType' => collect(['salary', 'expense', 'subscription'])->mapWithKeys(fn ($t) => [$t => (int) $finished->sum(fn ($m) => $m['byType'][$t])]),
        ];
    }
}
