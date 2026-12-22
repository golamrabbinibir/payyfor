<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\PaymentProof;
use App\Support\Billing;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Customers send proof of a bank payment; the admin approves or rejects it. */
class ProofController extends Controller
{
    private const AMOUNT = 'regex:/^\d{1,10}(\.\d{1,2})?$/';

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'bank_account_id' => ['required', Rule::exists('bank_accounts', 'id')->where('active', true)],
            'amount' => ['required', self::AMOUNT, 'numeric', 'gt:0'],
            'txn_ref' => 'nullable|string|max:80',
            'screenshot' => 'required|file|mimes:jpg,jpeg,png,pdf|max:8192',
            'entry_ids' => 'nullable|array',
            'entry_ids.*' => 'integer',
        ]);

        PaymentProof::create([
            'client_id' => $user->id,
            'bank_account_id' => $data['bank_account_id'],
            'amount' => Money::toMinor($data['amount']),
            'txn_ref' => $data['txn_ref'] ?? null,
            'entry_ids' => Billing::own($user, $data['entry_ids'] ?? []),
            // Private disk: only the admin and the sender can open it.
            'proof_path' => $request->file('screenshot')->store('proofs', 'local'),
        ]);

        return redirect()->route('portal.payments')->with('ok', 'Payment sent for approval. It counts once the admin approves it.');
    }

    public function file(Request $request, PaymentProof $proof)
    {
        abort_unless($request->user()->isAdmin() || $proof->client_id === $request->user()->id, 404);
        abort_unless(Storage::disk('local')->exists($proof->proof_path), 404);

        return Storage::disk('local')->response($proof->proof_path);
    }

    /* Admin side. */

    public function index()
    {
        return view('admin.approvals', [
            'pending' => PaymentProof::pending()->with('client', 'bank')->oldest('id')->get(),
            'closed' => PaymentProof::where('status', '!=', 'pending')->with('client', 'bank')->latest('updated_at')->limit(30)->get(),
        ]);
    }

    public function approve(Request $request, PaymentProof $proof)
    {
        $data = $request->validate(['amount' => ['required', self::AMOUNT, 'numeric', 'gt:0']]);

        DB::transaction(function () use ($request, $proof, $data) {
            // Locked so that a double click cannot count the money twice.
            $proof = PaymentProof::lockForUpdate()->findOrFail($proof->id);
            abort_unless($proof->status === 'pending', 404);
            $amount = Money::toMinor($data['amount']);
            $payment = $proof->client->payments()->create([
                'paid_on' => $proof->created_at->timezone('Asia/Dhaka')->toDateString(),
                'amount' => $amount,
                'method' => $proof->bank->type,
                'bank_account_id' => $proof->bank_account_id,
                'entry_ids' => $proof->entry_ids,
                'note' => $proof->txn_ref ? 'Txn ' . $proof->txn_ref : null,
                'created_by' => $request->user()->id,
            ]);
            $proof->update(['status' => 'approved', 'amount' => $amount, 'payment_id' => $payment->id]);
        });

        return redirect()->route('admin.approvals.index')->with('ok', 'Payment approved.');
    }

    public function reject(Request $request, PaymentProof $proof)
    {
        abort_unless($proof->status === 'pending', 404);
        $data = $request->validate(['reason' => 'nullable|string|max:190']);
        $proof->update(['status' => 'rejected', 'reason' => $data['reason'] ?? null]);

        return redirect()->route('admin.approvals.index')->with('ok', 'Payment rejected.');
    }
}
