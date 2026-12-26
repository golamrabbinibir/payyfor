@php
    use App\Support\Money;
    $client = $bill->client;
    $rows = $summary['new']->concat($summary['previous']);
    $dollars = (int) $rows->sum(fn (array $r) => $r['entry']->dollar_cents);
    $title = 'Your invoice ' . $bill->number();
    [$tone, $label] = ['info', 'Invoice'];
    $portalUrl = $client->loginUrl();
    $preview = 'Balance due ' . Money::taka($summary['due']);
@endphp
@extends('mail.layout')
@section('body')
<p style="margin:0 0 4px;font-size:15px;line-height:1.6">Hello {{ $client->name }},</p>
<p style="margin:0;font-size:15px;line-height:1.6">Here is your invoice.</p>
@include('mail.parts.highlight', ['caption' => 'Balance due', 'value' => Money::taka($summary['due']), 'note' => $rows->count() . ' top-up(s) · ' . Money::usd($dollars)])
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px;font-size:13px">
    @foreach ($summary['new'] as $row)
        <tr>
            <td style="padding:9px 0;border-bottom:1px solid #eee6e3"><b>{{ $row['entry']->ad_account_name }}</b><br><span style="color:#8d8480">{{ $row['entry']->entry_date->format('d M Y') }} · {{ $row['entry']->number() }}{{ $row['entry']->card_last4 ? ' · Card ' . $row['entry']->maskedCard() : '' }} · {{ Money::usd($row['entry']->dollar_cents) }}</span></td>
            <td align="right" style="padding:9px 0;border-bottom:1px solid #eee6e3;white-space:nowrap"><b>{{ Money::taka($row['amount']) }}</b></td>
        </tr>
    @endforeach
    @if ($summary['previous']->count())
        <tr>
            <td style="padding:9px 0;border-bottom:1px solid #eee6e3"><b>Previous due</b><br><span style="color:#8d8480">{{ $summary['previous']->count() }} earlier invoice(s) · <a href="{{ route('bill.made', $bill->token) }}">see details</a></span></td>
            <td align="right" style="padding:9px 0;border-bottom:1px solid #eee6e3;white-space:nowrap"><b>{{ Money::taka($summary['previous']->sum('due')) }}</b></td>
        </tr>
    @endif
</table>
@include('mail.parts.rows', ['rows' => [
    'Total dollars' => Money::usd($dollars),
    'Total payable' => Money::taka($summary['total']),
    'Paid' => Money::taka($summary['paid']),
    'Balance due' => Money::taka($summary['due']),
]])
@include('mail.parts.button', ['url' => route('bill.made', $bill->token), 'label' => 'View invoice'])
@endsection
