@php use App\Support\Money; @endphp
<p>Hello {{ $entry->client->name }},</p>
<p>Funds have been added to your ad account.</p>
<table cellpadding="6" border="1" style="border-collapse:collapse">
    <tr><td>Date</td><td>{{ $entry->entry_date->format('d M Y') }}</td></tr>
    <tr><td>Reference</td><td>{{ $entry->reference }}</td></tr>
    <tr><td>Ad account</td><td>{{ $entry->ad_account_name }}</td></tr>
    <tr><td>Ad account ID</td><td>{{ $entry->ad_account_id }}</td></tr>
    <tr><td>Dollars</td><td>{{ Money::usd($entry->dollar_cents) }}</td></tr>
    <tr><td>Rate</td><td>৳{{ Money::plain($entry->sell_rate) }} per $</td></tr>
    <tr><td>Amount</td><td><strong>{{ Money::taka($entry->sellTotal()) }}</strong></td></tr>
</table>
@php $due = $entry->client->totals()['due']; @endphp
<p>{{ $due < 0 ? 'Your advance' : 'Your total due' }} (all ad accounts together): <strong>{{ Money::taka(abs($due)) }}</strong></p>
<p>Full history: <a href="{{ $entry->client->loginUrl() }}">{{ $entry->client->loginUrl() }}</a></p>
