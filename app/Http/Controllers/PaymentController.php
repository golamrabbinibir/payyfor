<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\ClientBill;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\User;
use App\Support\Billing;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    /** One row per client (or vendor) with a single combined due. */
    public function index(Request $request)
    {
        $role = $request->query('role') === 'vendor' ? 'vendor' : 'client';
        $money = DashboardController::money(User::where('role', $role)->get());
        $history = Payment::with('user')->whereHas('user', fn ($q) => $q->where('role', $role))
            ->latest('paid_on')->latest('id')->limit(15)->get();

        $banks = BankAccount::orderBy('bank_name')->get()->keyBy('id');

        return view('admin.payments', compact('role', 'money', 'history', 'banks'));
    }

    /** Payment In (from a customer) or Payment Send (to a supplier): the amount, then the bills it is for. */
    public function create(User $user)
    {
        abort_if($user->isAdmin(), 404);

        $bills = Billing::bills($user);
        $open = $bills->where('due', '>', 0)->keyBy(fn (array $b) => $b['entry']->id);

        // Bills made with a link first; then top-ups that are not on any of them.
        $made = ClientBill::where('client_id', $user->id)->latest('id')->get()->map(function (ClientBill $bill) use ($bills, $open) {
            $sum = $bill->summary($bills);
            $ids = $sum['new']->concat($sum['previous'])->map(fn (array $r) => $r['entry']->id)->filter(fn (int $id) => $open->has($id));

            return ['bill' => $bill, 'total' => $sum['total'], 'due' => $sum['due'], 'dues' => $ids->mapWithKeys(fn (int $id) => [$id => $open[$id]['due']])];
        })->filter(fn (array $row) => $row['due'] > 0)->values();
        $covered = $made->flatMap(fn (array $row) => $row['dues']->keys())->flip();

        return view('admin.pay', [
            'user' => $user,
            'made' => $made,
            'loose' => $open->reject(fn (array $b, int $id) => $covered->has($id))->values(),
            'due' => (int) $open->sum('due'),
            'banks' => BankAccount::orderBy('bank_name')->get(),
        ]);
    }

    public function store(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 404);

        $data = $request->validate([
            'paid_on' => 'required|date',
            'amount' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/', 'numeric', 'gt:0'],
            'method' => ['required', Rule::in($user->role === 'vendor' ? Payment::USDT_METHODS : Payment::METHODS)],
            'note' => 'nullable|string|max:255',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
            'entry_ids' => 'nullable|array',
            'entry_ids.*' => 'integer',
            'bill_ids' => 'nullable|array',
            'bill_ids.*' => 'integer',
        ]);
        // A ticked bill stands for every top-up on it.
        $onBills = ClientBill::where('client_id', $user->id)->whereIn('id', $data['bill_ids'] ?? [])->get()
            ->flatMap(fn (ClientBill $bill) => array_column($bill->items, 'id'))->all();
        $data['entry_ids'] = array_values(array_unique(array_merge($data['entry_ids'] ?? [], $onBills)));
        unset($data['bill_ids']);
        $data['entry_ids'] = Billing::own($user, $data['entry_ids'] ?? []);
        $data['amount'] = Money::toMinor($data['amount']);
        $data['currency'] = $user->currency();

        // From the Payment In / Send page: the money must be given a bill, and more bills if it is more.
        $pick = $request->boolean('pick');
        if ($pick) {
            $open = Billing::bills($user)->where('due', '>', 0);
            $chosen = $open->filter(fn (array $b) => in_array($b['entry']->id, $data['entry_ids'], true));
            if ($open->isNotEmpty() && $chosen->isEmpty()) {
                return back()->withErrors(['amount' => 'Select the bill this money is for.'])->withInput();
            }
            $over = $data['amount'] - $chosen->sum('due');
            if ($over > 0 && $chosen->count() < $open->count()) {
                return back()->withErrors(['amount' => Money::in($user->currency(), $over) . ' is still left over. Select another bill.'])->withInput();
            }
        }

        $user->payments()->create($data + ['created_by' => $request->user()->id]);

        if (! $pick) {
            return back()->with('ok', 'Payment saved.');
        }

        $after = Billing::bills($user)->filter(fn (array $b) => in_array($b['entry']->id, $data['entry_ids'], true));
        $left = (int) $after->sum('due');

        return redirect()->route('admin.payments.index', $user->role === 'vendor' ? ['role' => 'vendor'] : [])
            ->with('ok', Money::in($user->currency(), $data['amount']) . " saved for {$user->name}. "
                . ($left > 0 ? 'Still due on the selected bills: ' . Money::in($user->currency(), $left) . '.' : 'The selected bills are fully paid.'));
    }

    public function destroy(Payment $payment)
    {
        $payment->delete();
        // The customer must not keep seeing "approved" for money that no longer counts.
        PaymentProof::where('payment_id', $payment->id)->update(['status' => 'rejected', 'reason' => 'Removed by the admin']);

        return back()->with('ok', 'Payment deleted.');
    }
}
