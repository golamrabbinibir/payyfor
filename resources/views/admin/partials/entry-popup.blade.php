@php
    use App\Models\Entry;
    use App\Support\Money;
@endphp
<dialog data-show data-back="{{ route('admin.entries.index', request()->only('tab', 'period', 'bm', 'q', 'page')) }}">
    <div class="dhead">
        <div><h2>{{ Money::usd($entry->dollar_cents) }} to {{ $entry->ad_account_name }}</h2><p>{{ $entry->entry_date->format('d M Y') }} · added by {{ $entry->creator?->name }}</p></div>
        <button class="x" type="button" data-close>✕</button>
    </div>
    <p><span class="badge {{ $entry->status }}">{{ $entry->status }}</span> &nbsp;Reference <b class="mono">{{ $entry->reference }}</b></p>
    <dl>
        @foreach ([
            'Ad account' => $entry->ad_account_name, 'Ad account ID' => $entry->extraId() ?: null, 'Client' => $entry->client->name,
            'Client ID' => $entry->client->code(), 'Business Manager' => $entry->bm_name, 'BM ID' => $entry->bm_id,
            'Dollars' => Money::usd($entry->dollar_cents),
            'Supplier rate' => $entry->usdt_rate === null ? ($entry->buy_rate === null ? 'No rate' : '৳' . Money::plain($entry->buy_rate) . ' per $') : Money::rate($entry->usdt_rate) . ' USDT per $',
            'Card fee' => $entry->fee_rate ? $entry->feeText() . ($entry->fee_hidden ? ', hidden from the supplier' : '') : null,
            'Supplier bill' => $entry->buyUsdt() === null ? '—' : Money::usdt($entry->buyUsdt()),
            '1 USDT' => $entry->usdt_bdt === null ? '—' : '৳' . Money::plain($entry->usdt_bdt),
            'Cost in taka' => $entry->buyTotal() === null ? '—' : Money::taka($entry->buyTotal()),
            'Status' => ucfirst($entry->status), 'Card number' => $entry->fullCard(), 'Card type' => Entry::cardType($entry->card_number),
            'Supplier' => $entry->vendor->name, 'Selling rate' => '৳' . Money::plain($entry->sell_rate) . ' per $', 'Sale in taka' => Money::taka($entry->sellTotal()),
        ] as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value ?: '—' }}</dd></div>
        @endforeach
    </dl>
    @if ($entry->txn_id || $entry->note)
        <p class="muted">@if ($entry->txn_id)Transaction ID: {{ $entry->txn_id }}<br>@endif{{ $entry->note }}</p>
    @endif
    <p><a class="btn outline" target="_blank" href="{{ route('admin.entries.pdf', $entry) }}">@include('partials.icon', ['name' => 'download']) Download PDF</a></p>
    @if ($entry->receipt_path)
        <p><a class="btn outline" target="_blank" href="{{ route('admin.entries.receipt', $entry) }}">@include('partials.icon', ['name' => 'upload']) Open receipt</a></p>
    @endif
    <form method="post" action="{{ route('admin.entries.rate', $entry) }}" class="ratebox">
        @csrf @method('patch')
        <label>Supplier rate (USDT per $)<input name="usdt_rate" inputmode="decimal" value="{{ Money::rate($entry->usdt_rate) }}" required></label>
        <label>1 USDT = ৳<input name="usdt_bdt" inputmode="decimal" value="{{ Money::plain($entry->usdt_bdt) }}"></label>
        <button class="outline">@include('partials.icon', ['name' => 'coins']) Save rate</button>
    </form>
    <div class="actions">
        <form method="post" action="{{ route('admin.entries.destroy', $entry) }}" onsubmit="return confirm('Delete this top-up?')">
            @csrf @method('delete')<button class="danger">@include('partials.icon', ['name' => 'trash']) Delete</button>
        </form>
        <span></span>
        <a class="btn outline" href="{{ route('admin.entries.index', ['edit' => $entry->id]) }}">@include('partials.icon', ['name' => 'pen']) Edit</a>
        <button type="button" data-close>Done</button>
    </div>
</dialog>
