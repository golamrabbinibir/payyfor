<?php

namespace App\Http\Controllers;

use App\Mail\BillInvoice;
use App\Support\Money;
use App\Support\Push;
use Illuminate\Support\Facades\Mail;
use Throwable;
use App\Models\ClientBill;
use App\Models\User;
use App\Support\Billing;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ClientBillController extends Controller
{
    /** Bills the ticked top-ups together; with none ticked, everything not billed yet. */
    public function store(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 404);

        $all = Billing::bills($user);
        $open = $all->filter(fn (array $b) => $b['due'] > 0);
        $made = ClientBill::where('client_id', $user->id)->get();
        $billed = $made->pluck('items')->flatten(1)->pluck('id')->flip();
        $ticked = array_flip(array_map('intval', (array) $request->input('entry_ids', [])));
        // Ticked ones go on the bill paid or not, so a month's bill shows both.
        $new = $ticked
            ? $all->filter(fn (array $b) => isset($ticked[$b['entry']->id]))
            : $open->reject(fn (array $b) => $billed->has($b['entry']->id));
        if ($new->isEmpty() && $open->isEmpty()) {
            return back()->withErrors(['bill' => 'Nothing is unpaid, so there is no bill to make.']);
        }

        $ids = $new->map(fn (array $b) => $b['entry']->id)->sort()->values()->all();
        if ($ids && $same = $made->first(fn (ClientBill $m) => collect($m->newIds())->sort()->values()->all() === $ids)) {
            return redirect()->to(route('admin.users.show', $user) . '#bills-made')
                ->with('ok', "{$same->number()} already covers these. Copy its link and send it.");
        }
        $from = $new->min(fn (array $b) => $b['entry']->entry_date);
        // Carried over: what was billed before, or is older than this bill, and is still owed.
        $previous = $open->reject(fn (array $b) => $new->contains(fn (array $n) => $n['entry']->id === $b['entry']->id))
            ->filter(fn (array $b) => $billed->has($b['entry']->id) || ($from && $b['entry']->entry_date->lt($from)));

        $bill = ClientBill::create([
            'client_id' => $user->id,
            'token' => Str::random(48),
            'items' => $new->map(fn (array $b) => ['id' => $b['entry']->id, 'carried' => null])
                ->concat($previous->map(fn (array $b) => ['id' => $b['entry']->id, 'carried' => $b['due']]))
                ->values()->all(),
            'created_by' => $request->user()->id,
        ]);

        $due = Money::in($user->currency(), $bill->summary()['due']);
        Push::send($user, "New bill {$bill->number()}", "Due $due", route('bill.made', $bill->token));
        $mail = $user->role === 'client' ? $this->send($user, $bill) : '';

        return redirect()->to(route('admin.users.show', $user) . '#bills-made')
            ->with('ok', "Bill {$bill->number()} is ready.$mail");
    }

    public function mail(User $user, ClientBill $bill)
    {
        abort_unless($bill->client_id === $user->id && $user->role === 'client', 404);

        return redirect()->to(route('admin.users.show', $user) . '#bills-made')->with('ok', trim($this->send($user, $bill)));
    }

    /** A mail failure never loses the bill. */
    private function send(User $user, ClientBill $bill): string
    {
        if (! $user->hasLogin()) {
            return ' This customer has no email address, so send the link yourself.';
        }
        try {
            Mail::to($user->email)->send(new BillInvoice($bill));
        } catch (Throwable $e) {
            report($e);

            return ' The invoice email could not be sent; send the link yourself.';
        }

        return config('mail.default') === 'log'
            ? ' Email is not set up yet, so the invoice was not delivered.'
            : " Invoice emailed to {$user->email}.";
    }

    public function destroy(User $user, ClientBill $bill)
    {
        abort_unless($bill->client_id === $user->id, 404);
        $bill->delete();

        return redirect()->route('admin.users.show', $user)->with('ok', 'Bill deleted. Its link no longer opens.');
    }

    /** Opens without signing in. Read only. */
    public function show(string $token)
    {
        $bill = ClientBill::where('token', $token)->firstOrFail();
        $user = $bill->client;
        abort_unless($user && $user->active, 404);

        return response()->view('client-bill', ['bill' => $bill, 'user' => $user, 'summary' => $bill->summary()])->withHeaders([
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
