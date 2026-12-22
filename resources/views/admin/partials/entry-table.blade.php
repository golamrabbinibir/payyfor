@php use App\Support\Money; @endphp
<div class="table">
    <table>
        <thead>
        <tr><th>Date</th><th>Ad account</th><th>Business Manager</th><th>Card</th><th>Vendor</th><th class="num">Dollars</th><th class="num">Buy rate</th><th class="num">Sell</th><th>Status</th></tr>
        </thead>
        <tbody>
        @forelse ($entries as $entry)
            <tr class="click" tabindex="0" onclick="document.getElementById('entry{{ $entry->id }}').showModal()"
                onkeydown="if (event.key === 'Enter') this.click()">
                <td><b>{{ $entry->entry_date->format('d M') }}</b><small>{{ $entry->creator?->name }}</small></td>
                <td><b>{{ $entry->ad_account_name }}</b><small>{{ $entry->ad_account_id }} · {{ $entry->client->name }}</small><small>Client ID {{ $entry->client->code() }}</small></td>
                <td>{{ $entry->bm_name }}<small>{{ $entry->bm_id }}</small></td>
                <td class="mono">{{ \App\Models\Entry::cardType($entry->card_number) }} {{ $entry->maskedCard() }}</td>
                <td>{{ $entry->vendor->name }}</td>
                <td class="num"><b>{{ Money::usd($entry->dollar_cents) }}</b></td>
                <td class="num">
                    @if ($entry->buy_rate === null)
                        <span class="badge pending">No rate</span>
                    @else
                        ৳{{ Money::plain($entry->buy_rate) }}<small>{{ Money::taka($entry->buyTotal()) }}</small>
                    @endif
                </td>
                <td class="num">৳{{ Money::plain($entry->sell_rate) }}<small>{{ Money::taka($entry->sellTotal()) }}</small></td>
                <td><span class="badge {{ $entry->status }}">{{ $entry->status }}</span></td>
            </tr>
        @empty
            <tr><td colspan="9">Nothing here yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@foreach ($entries as $entry)
    <dialog id="entry{{ $entry->id }}">
        <div class="head">
            <h2>{{ Money::usd($entry->dollar_cents) }} to {{ $entry->ad_account_name }}</h2>
            <form method="dialog" class="no-print"><button class="light" aria-label="Close">✕</button></form>
        </div>
        <p class="muted">{{ $entry->entry_date->format('d M Y') }} · added by {{ $entry->creator?->name }}</p>
        <p><span class="badge {{ $entry->status }}">{{ $entry->status }}</span> Reference <b class="mono">{{ $entry->reference }}</b></p>
        <dl>
            @foreach ([
                'Ad account' => $entry->ad_account_name, 'Ad account ID' => $entry->ad_account_id, 'Client' => $entry->client->name,
                'Client ID' => $entry->client->code(), 'Business Manager' => $entry->bm_name, 'BM ID' => $entry->bm_id,
                'Dollars' => Money::usd($entry->dollar_cents),
                'Buying rate' => $entry->buy_rate === null ? 'Not set' : '৳' . Money::plain($entry->buy_rate) . ' per $',
                'Cost in taka' => $entry->buy_rate === null ? '—' : Money::taka($entry->buyTotal()),
                'Selling rate' => '৳' . Money::plain($entry->sell_rate) . ' per $', 'Sale in taka' => Money::taka($entry->sellTotal()),
                'Card number' => $entry->fullCard(), 'Card type' => \App\Models\Entry::cardType($entry->card_number),
                'Vendor' => $entry->vendor->name, 'Transaction ID' => $entry->txn_id, 'Note' => $entry->note,
            ] as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ $value ?: '—' }}</dd></div>
            @endforeach
        </dl>
        <div class="no-print">
            <p>
                <button class="light" type="button" onclick="document.body.classList.add('print-one'); window.print(); document.body.classList.remove('print-one')">Download PDF</button>
                @if ($entry->receipt_path)
                    <a class="btn light" target="_blank" href="{{ route('admin.entries.receipt', $entry) }}">Open receipt</a>
                @endif
            </p>
            <form method="post" action="{{ route('admin.entries.rate', $entry) }}" class="ratebox">
                @csrf @method('patch')
                <label>Change the buying rate (৳ per $)<input name="buy_rate" inputmode="decimal" value="{{ Money::plain($entry->buy_rate) }}" required></label>
                <button class="light">Save rate</button>
            </form>
            <div class="actions">
                <form method="post" action="{{ route('admin.entries.destroy', $entry) }}" onsubmit="return confirm('Delete this top-up?')">
                    @csrf @method('delete')<button class="danger">Delete</button>
                </form>
                <span></span>
                <a class="btn light" href="{{ route('admin.entries.edit', $entry) }}">Edit</a>
                <form method="dialog"><button>Done</button></form>
            </div>
        </div>
    </dialog>
@endforeach
