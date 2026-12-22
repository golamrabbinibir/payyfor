<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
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
        ]);
        // Bills only exist for customers.
        $data['entry_ids'] = $user->role === 'client' ? Billing::own($user, $data['entry_ids'] ?? []) : null;
        $data['amount'] = Money::toMinor($data['amount']);
        $data['currency'] = $user->currency();

        $user->payments()->create($data + ['created_by' => $request->user()->id]);

        return back()->with('ok', 'Payment saved.');
    }

    public function destroy(Payment $payment)
    {
        $payment->delete();
        // The customer must not keep seeing "approved" for money that no longer counts.
        PaymentProof::where('payment_id', $payment->id)->update(['status' => 'rejected', 'reason' => 'Removed by the admin']);

        return back()->with('ok', 'Payment deleted.');
    }
}
