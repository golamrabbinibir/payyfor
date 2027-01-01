@php
    use App\Models\Entry;
    use App\Support\Money;
    $keep = request()->routeIs('admin.entries.index') ? request()->only('tab', 'period', 'bm', 'q', 'page') : [];
@endphp
<div class="table" data-short>
    <table>
        <thead>
        <tr><th>Date</th><th>Ad account</th><th>Business Manager</th><th>Card</th><th>Supplier</th><th class="num">Dollars</th><th class="num">Rate</th><th>Status</th></tr>
        </thead>
        <tbody>
        @forelse ($entries as $entry)
            <tr class="click" tabindex="0" data-href="{{ route('admin.entries.index', $keep + ['open' => $entry->id]) }}">
                <td><b>{{ $entry->entry_date->format('d M') }}</b><small>{{ $entry->creator?->initials() }}</small></td>
                <td><b>{{ $entry->ad_account_name }}</b><small class="mono">{{ $entry->extraId() }} <strong>{{ $entry->client->name }}</strong></small><small>Client ID {{ $entry->client->code() }}</small></td>
                <td>{{ $entry->bm_name }}<small class="mono">{{ $entry->bm_id }}</small></td>
                <td><a class="cardlink" href="{{ route('admin.entries.index', $keep + ['card' => Entry::cardKey($entry->card_number)]) }}">{{ Entry::cardType($entry->card_number) }} ····{{ $entry->card_last4 }}</a></td>
                <td>{{ $entry->vendor->name }}</td>
                <td class="num"><b>{{ Money::usd($entry->dollar_cents) }}</b></td>
                <td class="num">
                    @if ($entry->usdt_rate !== null)
                        {{ Money::rate($entry->usdt_rate) }} USDT @if ($entry->supplier_rate_at)<small>set by supplier</small>@endif<small>{{ Money::usdt($entry->buyUsdt()) }}</small><small class="{{ $entry->buyTotal() === null ? 'warn' : '' }}">{{ $entry->buyTotal() === null ? 'No ৳ price' : Money::taka($entry->buyTotal()) }}</small>
                    @elseif ($entry->buy_rate !== null)
                        ৳{{ Money::plain($entry->buy_rate) }}<small>{{ Money::taka($entry->buyTotal()) }}</small>
                    @else
                        <span class="warn">No rate</span>
                    @endif
                </td>
                <td><span class="badge {{ $entry->status }}">{{ $entry->status }}</span></td>
            </tr>
        @empty
            <tr><td colspan="8">Nothing here yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
