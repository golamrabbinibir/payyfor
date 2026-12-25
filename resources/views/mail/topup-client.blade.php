@php
    use App\Support\Money;
    $due = $entry->client->totals()['due'];
    $title = 'Your ad account has been topped up';
    [$tone, $label] = ['ok', 'Top-up'];
    $portalUrl = $entry->client->loginUrl();
    $preview = Money::usd($entry->dollar_cents) . ' added to ' . $entry->ad_account_name;
@endphp
@extends('mail.layout')
@section('body')
<p style="margin:0 0 4px;font-size:15px;line-height:1.6">Hello {{ $entry->client->name }},</p>
<p style="margin:0;font-size:15px;line-height:1.6">Your top-up is done. Here are the details.</p>
@include('mail.parts.highlight', ['caption' => 'Added to ad account', 'value' => Money::usd($entry->dollar_cents), 'note' => $entry->ad_account_name])
@include('mail.parts.rows', ['rows' => [
    'Date' => $entry->entry_date->format('d M Y'),
    'Reference' => $entry->reference,
    'Ad account' => $entry->ad_account_name,
    'Ad account ID' => $entry->extraId() ?: null,
    'Rate' => '৳' . Money::plain($entry->sell_rate) . ' per $',
    'Amount' => Money::taka($entry->sellTotal()),
    ($due < 0 ? 'Your advance' : 'Total due') . ' (all ad accounts)' => Money::taka(abs($due)),
]])
@include('mail.parts.button', ['url' => $entry->client->loginUrl(), 'label' => 'View bills and history'])
@endsection
