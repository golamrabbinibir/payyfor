<?php

namespace App\Support;

use App\Models\BankAccount;
use App\Models\FundRequest;
use App\Models\PaymentProof;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/** One timeline for a customer: top-ups, money received and whatever is still waiting. Newest first. */
class Feed
{
    public static function for(User $client, Collection $bills): Collection
    {
        $status = $bills->keyBy(fn (array $b) => $b['entry']->id);
        $banks = BankAccount::all()->keyBy('id');
        $items = collect();

        foreach ($client->entries()->get() as $entry) {
            $refund = $entry->status === 'refund';
            $bill = $status->get($entry->id);
            $items->push([
                'kind' => 'topup', 'label' => $refund ? 'Refund' : 'Top-up',
                'title' => 'Top-up to ' . $entry->ad_account_name,
                'detail' => ($entry->extraId() ? $entry->extraId() . ' · ' : '') . $entry->maskedCard(),
                'at' => self::at($entry->entry_date, $entry->created_at),
                'amount' => Money::usd($entry->dollar_cents), 'sub' => Money::taka($entry->sellTotal()),
                'move' => $refund ? 0 : $entry->sellTotal(),
                'badge' => $refund ? ['off', 'refunded'] : ['paid' => ['done', 'paid'], 'partial' => ['pending', 'part paid'], 'due' => ['off', 'due']][$bill['status']],
                'url' => route('invoices.topup', $entry),
            ]);
        }

        foreach ($client->payments()->get() as $payment) {
            $items->push([
                'kind' => 'payment', 'label' => 'Payment',
                'title' => 'Payment via ' . ($banks->get($payment->bank_account_id)?->bank_name ?? $payment->method),
                'detail' => $payment->note,
                'at' => self::at($payment->paid_on, $payment->created_at),
                'amount' => Money::taka($payment->amount), 'sub' => null, 'move' => -$payment->amount,
                'badge' => ['done', 'received'],
                'url' => route('invoices.payment', $payment),
            ]);
        }

        // Approved ones already show as payments, done requests as top-ups.
        foreach (PaymentProof::where('client_id', $client->id)->where('status', '!=', 'approved')->get() as $proof) {
            $items->push([
                'kind' => 'payment', 'label' => 'Payment',
                'title' => 'Payment sent to ' . ($banks->get($proof->bank_account_id)?->bank_name ?? 'bank'),
                'detail' => $proof->reason ?: $proof->txn_ref,
                'at' => self::local($proof->created_at),
                'amount' => Money::taka($proof->amount), 'sub' => null, 'move' => null,
                'badge' => $proof->status === 'pending' ? ['pending', 'waiting'] : ['off', 'rejected'],
                'url' => null, 'file' => route('proofs.file', $proof),
            ]);
        }

        foreach (FundRequest::where('client_id', $client->id)->where('status', '!=', 'done')->get() as $asked) {
            $items->push([
                'kind' => 'request', 'label' => 'Request',
                'title' => 'Fund request for ' . $asked->ad_account_name,
                'detail' => $asked->reason ?: $asked->ad_account_id,
                'at' => self::local($asked->created_at),
                'amount' => Money::usd($asked->dollar_cents), 'sub' => null, 'move' => null,
                'badge' => $asked->status === 'pending' ? ['pending', 'waiting'] : ['off', 'rejected'],
                'url' => null,
            ]);
        }

        // Walk from the oldest to note the due before and after each line that changes it.
        $due = 0;

        return $items->sortBy(fn (array $i) => $i['at']->format('Y-m-d H:i:s'))->values()->map(function (array $item) use (&$due) {
            if ($item['move']) {
                $item['before'] = $due;
                $due += $item['move'];
                $item['after'] = $due;
            }

            return $item;
        })->reverse()->values();
    }

    private static function local(Carbon $time): Carbon
    {
        return $time->copy()->timezone('Asia/Dhaka');
    }

    /** The business date, with the time of day the line was entered. */
    private static function at(Carbon $date, Carbon $created): Carbon
    {
        return Carbon::parse($date->toDateString() . ' ' . self::local($created)->format('H:i:s'));
    }
}
