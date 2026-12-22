<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Entry;
use App\Models\Payment;
use App\Support\Billing;
use Illuminate\Http\Request;

/** Printable invoices. They only ever carry the customer's side: no vendor, buying rate or full card. */
class InvoiceController extends Controller
{
    public function topup(Request $request, Entry $entry)
    {
        $this->allow($request, $entry->client_id);
        $bill = Billing::bills($entry->client)->first(fn (array $b) => $b['entry']->id === $entry->id);

        return view('invoices.topup', compact('entry', 'bill'));
    }

    public function payment(Request $request, Payment $payment)
    {
        $this->allow($request, $payment->user_id);
        // Money paid to suppliers is not a customer receipt.
        abort_unless($payment->user->role === 'client', 404);
        $bank = BankAccount::find($payment->bank_account_id);

        return view('invoices.payment', compact('payment', 'bank'));
    }

    private function allow(Request $request, int $owner): void
    {
        abort_unless($request->user()->isAdmin() || $request->user()->id === $owner, 404);
    }
}
