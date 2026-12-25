<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Every top-up is one bill: what a customer owes us in taka, or what we owe a
 * supplier in USDT (once it has a rate). Money paid is first put on the bills
 * it was meant for; anything left over pays the oldest open bills.
 */
class Billing
{
    /** Oldest first: ['entry', 'total', 'paid', 'due', 'status' => paid|partial|due, 'history' => [['date', 'amount']]]. */
    public static function bills(User $client): Collection
    {
        $vendor = $client->role === 'vendor';
        $bills = [];
        foreach ($client->entries()->where('status', '!=', 'refund')->orderBy('entry_date')->orderBy('id')->get() as $entry) {
            $total = $vendor ? $entry->buyUsdt() : $entry->sellTotal();
            if ($total === null) {
                continue;
            }
            $bills[$entry->id] = ['entry' => $entry, 'total' => $total, 'paid' => 0, 'history' => []];
        }

        // Money left over from a payment keeps its date until it lands on a bill.
        $spare = [];
        foreach (($vendor ? $client->ledgerPayments() : $client->payments())->orderBy('paid_on')->orderBy('id')->get() as $payment) {
            $left = (int) $payment->amount;
            $chosen = array_flip($payment->entry_ids ?? []);
            foreach (array_keys($bills) as $id) {
                if (isset($chosen[$id])) {
                    $take = min($left, $bills[$id]['total'] - $bills[$id]['paid']);
                    $bills[$id]['paid'] += $take;
                    if ($take > 0) {
                        $bills[$id]['history'][] = ['date' => $payment->paid_on, 'amount' => $take];
                    }
                    $left -= $take;
                }
            }
            if ($left > 0) {
                $spare[] = ['date' => $payment->paid_on, 'amount' => $left];
            }
        }

        foreach (array_keys($bills) as $id) {
            while ($spare && ($need = $bills[$id]['total'] - $bills[$id]['paid']) > 0) {
                $take = min($need, $spare[0]['amount']);
                $bills[$id]['paid'] += $take;
                $bills[$id]['history'][] = ['date' => $spare[0]['date'], 'amount' => $take];
                if (($spare[0]['amount'] -= $take) === 0) {
                    array_shift($spare);
                }
            }
        }

        return collect($bills)->map(function (array $bill) {
            $bill['due'] = $bill['total'] - $bill['paid'];
            $bill['status'] = $bill['due'] === 0 ? 'paid' : ($bill['paid'] > 0 ? 'partial' : 'due');

            return $bill;
        })->values();
    }

    /** Dollars not yet paid for: a part-paid bill counts in proportion. */
    public static function dueDollars(Collection $bills): int
    {
        return (int) $bills->sum(fn (array $b) => $b['total'] ? (int) round($b['entry']->dollar_cents * $b['due'] / $b['total']) : 0);
    }

    /** Keeps only bill ids that really belong to this customer. */
    public static function own(User $client, array $ids): array
    {
        return $client->entries()->whereIn('id', array_map('intval', $ids))->pluck('id')->all();
    }
}
