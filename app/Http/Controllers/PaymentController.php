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

        $open = Billing::bills($user)->where('due', '>', 0)->values();

        return view('admin.pay', [
            'user' => $user,
            'open' => $open,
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

        // From the Payment In / Send page nothing is chosen: the oldest dues are paid first.
        $pick = $request->boolean('pick');
        $before = $pick ? Billing::bills($user)->where('due', '>', 0)->map(fn (array $b) => $b['entry']->id)->flip() : null;

        $user->payments()->create($data + ['created_by' => $request->user()->id]);

        if (! $pick) {
            return back()->with('ok', 'Payment saved.');
        }

        $after = Billing::bills($user);
        $cleared = $after->filter(fn (array $b) => $b['due'] === 0 && $before->has($b['entry']->id))->count();
        $left = (int) $after->sum('due');

        return redirect()->route('admin.payments.index', $user->role === 'vendor' ? ['role' => 'vendor'] : [])
            ->with('ok', Money::in($user->currency(), $data['amount']) . " saved for {$user->name}. $cleared invoice(s) now fully paid. "
                . ($left > 0 ? 'Total still due: ' . Money::in($user->currency(), $left) . '.' : 'Nothing is due.'));
    }

    public function destroy(Payment $payment)
    {
        $payment->delete();
        // The customer must not keep seeing "approved" for money that no longer counts.
        PaymentProof::where('payment_id', $payment->id)->update(['status' => 'rejected', 'reason' => 'Removed by the admin']);

        return back()->with('ok', 'Payment deleted.');
    }
}
