<?php

namespace App\Support;

use App\Models\Entry;
use App\Models\FundRequest;
use App\Models\Message;
use App\Models\PaymentProof;
use App\Models\User;
use Illuminate\Support\Collection;

/** What the bell at the top shows. Built from the records themselves, so nothing has to be kept in step. */
class Notices
{
    public static function for(User $me, int $limit = 30): Collection
    {
        $items = collect();
        $add = fn (string $text, $at, string $url) => $items->push(compact('text', 'at', 'url'));

        if ($me->isAdmin()) {
            if ($me->allows('requests')) {
                foreach (FundRequest::pending()->with('client')->latest()->limit($limit)->get() as $row) {
                    $add($row->client->name . ' requested funds of ' . Money::usd($row->dollar_cents), $row->created_at, route('admin.requests.index'));
                }
            }
            if ($me->allows('approvals')) {
                foreach (PaymentProof::pending()->with('client')->latest()->limit($limit)->get() as $row) {
                    $add($row->client->name . ' sent a payment of ' . Money::taka($row->amount) . ' to approve', $row->created_at, route('admin.approvals.index'));
                }
            }
            if ($me->allows('chat')) {
                foreach (\App\Models\VisitorMessage::unreadForAdmin()->latest()->limit($limit)->get()->unique('visitor_chat_id') as $row) {
                    $add('A website visitor sent a chat message', $row->created_at, route('admin.chat.index', ['visitor' => $row->visitor_chat_id]));
                }
                foreach (Message::unreadForAdmin()->latest()->limit($limit)->get()->unique('user_id') as $row) {
                    if ($from = User::find($row->user_id)) {
                        $add($from->name . ' sent a chat message', $row->created_at, route('admin.chat.index'));
                    }
                }
            }
        } elseif ($me->role === 'client') {
            foreach (Entry::where('client_id', $me->id)->where('status', '!=', 'refund')->latest()->limit($limit)->get() as $row) {
                $add('New top-up of ' . Money::usd($row->dollar_cents) . ' to ' . $row->ad_account_name, $row->created_at, route('portal.funds'));
            }
            self::bills($me, $limit, $add);
            foreach (FundRequest::where('client_id', $me->id)->where('status', '!=', 'pending')->latest('updated_at')->limit($limit)->get() as $row) {
                $add('Your fund request of ' . Money::usd($row->dollar_cents) . ' was ' . ($row->status === 'rejected' ? 'not accepted' : 'completed'), $row->updated_at, route('portal.requests'));
            }
            foreach (PaymentProof::where('client_id', $me->id)->where('status', '!=', 'pending')->latest('updated_at')->limit($limit)->get() as $row) {
                $add('Your payment of ' . Money::taka($row->amount) . ' was ' . ($row->status === 'rejected' ? 'not accepted' : 'approved'), $row->updated_at, route('portal.payments'));
            }
        } else {
            self::bills($me, $limit, $add);
            foreach (Entry::where('vendor_id', $me->id)->latest()->limit($limit)->get() as $row) {
                $add('New top-up of ' . Money::usd($row->dollar_cents), $row->created_at, route('portal.funds'));
            }
            foreach ($me->ledgerPayments()->latest()->limit($limit)->get() as $row) {
                $add('Payment of ' . Money::usdt($row->amount) . ' recorded', $row->created_at, route('portal.payments'));
            }
        }

        return $items->sortByDesc('at')->take($limit)->values();
    }

    private static function bills(User $me, int $limit, \Closure $add): void
    {
        foreach (\App\Models\ClientBill::where('client_id', $me->id)->latest('id')->limit($limit)->get() as $row) {
            $add('New bill ' . $row->number(), $row->created_at, route('bill.made', $row->token));
        }
    }

    public static function unread(User $me, Collection $items): int
    {
        return $items->filter(fn ($item) => ! $me->notified_at || $item['at']->gt($me->notified_at))->count();
    }
}
