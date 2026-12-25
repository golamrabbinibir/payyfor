@extends('admin.print.layout')
@section('title', "PayyFor top-up {$entry->entry_date->format('Y-m-d')} {$entry->ad_account_name}")
@section('content')
@php use App\Support\Money; @endphp
<p class="kicker">Top-up</p>
<h1>{{ $entry->entry_date->format('d M Y') }} · {{ $entry->ad_account_name }}</h1>
<div>{{ Money::usd($entry->dollar_cents) }} added · {{ $entry->client->name }}</div>
<div class="hero"><small>Dollars added · {{ $entry->status }}</small><b>{{ Money::usd($entry->dollar_cents) }}</b></div>
<div class="grid">
    @foreach ([
        'Ad account' => $entry->ad_account_name, 'Ad account ID' => $entry->extraId() ?: null,
        'Client' => $entry->client->name, 'Client ID' => $entry->client->code(),
        'Business Manager' => $entry->bm_name, 'BM ID' => $entry->bm_id,
        'Dollars' => Money::usd($entry->dollar_cents), 'Supplier rate' => $entry->usdt_rate !== null ? Money::rate($entry->usdt_rate) . ' USDT per $1' : ($entry->buy_rate === null ? 'No rate' : '৳' . Money::plain($entry->buy_rate) . ' per $1'),
        'Card fee' => $entry->fee_rate ? $entry->feeText() : null,
        'Cost' => $entry->buyTotal() === null ? '—' : Money::taka($entry->buyTotal()),
        'Card' => strtoupper(\App\Models\Entry::cardType($entry->card_number)) . ' ····' . $entry->card_last4,
        'Supplier' => $entry->vendor->name, 'Reference' => $entry->reference,
        'Payment proof' => $image ? 'Attached on the next page' : ($entry->receipt_path ? 'File kept in the system' : 'None'),
        'Added by' => $entry->creator?->name,
        'Added on' => $entry->created_at->format('d M Y, g:i A'), 'Top-up date' => $entry->entry_date->format('d M Y'),
    ] as $label => $value)
        <div><small>{{ $label }}</small>{{ $value ?: '—' }}</div>
    @endforeach
</div>
<p class="note">The card is shown shortened on purpose: only the brand and the last four digits are printed.</p>
@if ($image)<div class="page2"><img src="{{ $image }}" alt="Receipt"></div>@endif
@endsection
