{{-- $viewer decides what is printed: a client gets the selling side and last 4 digits only,
     a vendor gets the buying side and the full card number. --}}
@php
    use App\Support\Money;
    $vendor = $viewer === 'vendor';
@endphp
<h2>Fund history</h2>
<div class="table">
    <table>
        <thead>
        <tr><th>Date / Ref</th><th>Ad account</th><th>Card</th><th class="num">Dollars</th><th class="num">Rate</th><th class="num">Amount</th><th>Status</th></tr>
        </thead>
        <tbody>
        @forelse ($entries as $entry)
            @php
                $rate = $vendor ? $entry->buy_rate : $entry->sell_rate;
                $total = $vendor ? $entry->buyTotal() : $entry->sellTotal();
            @endphp
            <tr>
                <td>{{ $entry->entry_date->format('d M Y') }}<small class="mono">{{ $entry->reference }}</small></td>
                <td>{{ $entry->ad_account_name }}<small>{{ $entry->ad_account_id }}</small></td>
                <td class="mono">{{ $vendor ? $entry->fullCard() : $entry->maskedCard() }}</td>
                <td class="num">{{ Money::usd($entry->dollar_cents) }}</td>
                <td class="num">{{ $rate === null ? 'Rate pending' : Money::plain($rate) }}</td>
                <td class="num">{{ $total === null ? '—' : Money::taka($total) }}</td>
                <td><span class="badge {{ $entry->status }}">{{ $entry->status }}</span></td>
            </tr>
        @empty
            <tr><td colspan="7">Nothing yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="pages">{{ $entries->links('pagination::simple-default') }}</div>

<h2>Payments</h2>
<div class="table">
    <table>
        <thead><tr><th>Date</th><th>Method</th><th>Note</th><th class="num">Amount</th>@if ($canDelete)<th></th>@endif</tr></thead>
        <tbody>
        @forelse ($payments as $payment)
            <tr>
                <td>{{ $payment->paid_on->format('d M Y') }}</td>
                <td>{{ $payment->method }}</td>
                <td>{{ $payment->note }}</td>
                <td class="num">{{ Money::taka($payment->amount) }}</td>
                @if ($canDelete)
                    <td>
                        <form method="post" action="{{ route('admin.payments.destroy', $payment) }}" onsubmit="return confirm('Delete this payment?')">
                            @csrf @method('delete')<button class="danger">Delete</button>
                        </form>
                    </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="{{ $canDelete ? 5 : 4 }}">No payments yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
