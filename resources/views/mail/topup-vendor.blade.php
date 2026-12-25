@php
    use App\Support\Money;
    $title = 'Your card was used for a top-up';
    [$tone, $label, $portal] = ['info', 'Card activity', 'Supplier portal'];
    $portalUrl = $entry->vendor->loginUrl();
    $card = \App\Models\Entry::cardType($entry->card_number) . ' ····' . $entry->card_last4;
    $preview = Money::usd($entry->dollar_cents) . ' on ' . $card;
    $rows = ['Date' => $entry->entry_date->format('d M Y'), 'Reference' => $entry->reference, 'Card' => $card];
    if ($entry->usdt_rate !== null) {
        $rows['Rate'] = Money::rate($entry->usdt_rate) . ' USDT per $1';
        if ($entry->showsFee()) {
            $rows['Total fund'] = Money::usdt($entry->fundUsdt());
        }
    }
    if ($entry->showsFee()) {
        $rows['Fee'] = $entry->feeText();
    }
    if ($entry->usdt_rate !== null) {
        $rows['Bill'] = Money::usdt($entry->buyUsdt());
    }
@endphp
@extends('mail.layout')
@section('body')
<p style="margin:0 0 4px;font-size:15px;line-height:1.6">Hello {{ $entry->vendor->name }},</p>
<p style="margin:0;font-size:15px;line-height:1.6">A new top-up was made with your card.</p>
@include('mail.parts.highlight', ['caption' => 'Amount charged', 'value' => Money::usd($entry->dollar_cents), 'note' => $card])
@include('mail.parts.rows', ['rows' => $rows])
@include('mail.parts.button', ['url' => $entry->vendor->loginUrl(), 'label' => 'Log in to see details'])
<p style="margin:12px 0 0;font-size:13px;color:#6d6a7c">The full card number is shown only after you log in.</p>
@endsection
