@php use App\Support\Money; @endphp
<p>Hello {{ $entry->vendor->name }},</p>
<p>Your card was used for a top-up.</p>
<table cellpadding="6" border="1" style="border-collapse:collapse">
    <tr><td>Date</td><td>{{ $entry->entry_date->format('d M Y') }}</td></tr>
    <tr><td>Reference</td><td>{{ $entry->reference }}</td></tr>
    <tr><td>Card</td><td>{{ \App\Models\Entry::cardType($entry->card_number) }} ····{{ $entry->card_last4 }}</td></tr>
    <tr><td>Dollars</td><td><strong>{{ Money::usd($entry->dollar_cents) }}</strong></td></tr>
</table>
<p>The full card number is shown after you log in: <a href="{{ $entry->vendor->loginUrl() }}">{{ $entry->vendor->loginUrl() }}</a></p>
