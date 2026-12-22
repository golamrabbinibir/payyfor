<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    /** One row per client (or vendor) with a single combined due. */
    public function index(Request $request)
    {
        $role = $request->query('role') === 'vendor' ? 'vendor' : 'client';
        $rows = User::where('role', $role)->orderBy('name')->get()
            ->map(fn (User $user) => ['user' => $user, 'totals' => $user->totals()])
            ->sortByDesc(fn (array $row) => $row['totals']['due'])->values();

        return view('admin.payments', compact('role', 'rows'));
    }

    public function store(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 404);

        $data = $request->validate([
            'paid_on' => 'required|date',
            'amount' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/', 'numeric', 'gt:0'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'note' => 'nullable|string|max:255',
        ]);
        $data['amount'] = Money::toMinor($data['amount']);

        $user->payments()->create($data + ['created_by' => $request->user()->id]);

        return back()->with('ok', 'Payment saved.');
    }

    public function destroy(Payment $payment)
    {
        $payment->delete();

        return back()->with('ok', 'Payment deleted.');
    }
}
