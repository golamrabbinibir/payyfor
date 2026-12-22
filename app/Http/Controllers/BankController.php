<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BankController extends Controller
{
    public function index()
    {
        return view('admin.banks', ['banks' => BankAccount::orderByDesc('active')->orderBy('bank_name')->get()]);
    }

    public function store(Request $request)
    {
        BankAccount::create($request->validate([
            'type' => ['required', Rule::in(BankAccount::TYPES)],
            'bank_name' => 'required|string|max:100',
            'account_name' => 'required|string|max:150',
            'account_number' => 'required|string|max:60',
            'branch' => 'nullable|string|max:150',
            'note' => 'nullable|string|max:255',
        ]));

        return back()->with('ok', 'Account added. Customers can now pay into it.');
    }

    /** Accounts are hidden, not deleted, so old payments keep their bank name. */
    public function toggle(BankAccount $bank)
    {
        $bank->update(['active' => ! $bank->active]);

        return back()->with('ok', $bank->active ? 'Shown to customers.' : 'Hidden from customers.');
    }
}
