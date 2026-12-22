<?php

namespace App\Http\Controllers;

use App\Models\FundRequest;
use App\Support\Money;
use Illuminate\Http\Request;

class FundRequestController extends Controller
{
    /* Customer side: always for the signed-in customer. */

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'account' => 'required|string|max:40',
            'ad_account_id' => 'required_if:account,new|nullable|string|max:40',
            'ad_account_name' => 'required_if:account,new|nullable|string|max:190',
            'dollars' => ['required', 'regex:/^\d{1,7}(\.\d{1,2})?$/', 'numeric', 'gt:0'],
            'note' => 'nullable|string|max:500',
        ]);

        if ($data['account'] === 'new') {
            $account = ['id' => trim($data['ad_account_id']), 'name' => trim($data['ad_account_name'])];
        } else {
            // Only an ad account that has been funded for this customer before.
            $entry = $user->entries()->where('ad_account_id', $data['account'])->latest('id')->first();
            abort_unless($entry, 422, 'Unknown ad account.');
            $account = ['id' => $entry->ad_account_id, 'name' => $entry->ad_account_name];
        }

        FundRequest::create([
            'client_id' => $user->id,
            'ad_account_id' => $account['id'],
            'ad_account_name' => $account['name'],
            'dollar_cents' => Money::toMinor($data['dollars']),
            'note' => $data['note'] ?? null,
        ]);

        return redirect()->route('portal.requests')->with('ok', 'Your fund request was sent.');
    }

    /* Admin side. */

    public function index()
    {
        return view('admin.requests', [
            'pending' => FundRequest::pending()->with('client')->oldest('id')->get(),
            'closed' => FundRequest::where('status', '!=', 'pending')->with('client')->latest('updated_at')->limit(30)->get(),
        ]);
    }

    public function reject(Request $request, FundRequest $fundRequest)
    {
        abort_unless($fundRequest->status === 'pending', 404);
        $data = $request->validate(['reason' => 'nullable|string|max:190']);
        $fundRequest->update(['status' => 'rejected', 'reason' => $data['reason'] ?? null]);

        return redirect()->route('admin.requests.index')->with('ok', 'Request rejected.');
    }
}
