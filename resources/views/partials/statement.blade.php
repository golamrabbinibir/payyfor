{{-- $viewer decides what is printed: a client gets the selling side and last 4 digits only,
     a vendor gets the buying side and the full card number. --}}
@php
    use App\Support\Money;
    $vendor = $viewer === 'vendor';
@endphp
@php
    $perAccount = $account->entries()->where('status', '!=', 'refund')->get()->groupBy('ad_account_id');
@endphp
@if ($perAccount->count())
    <h2>By ad account</h2>
    <div class="table" data-short>
        <table>
            <thead><tr><th>Ad account</th><th class="num">Top-ups</th><th class="num">Dollars</th><th class="num">Amount</th></tr></thead>
            <tbody>
            @foreach ($perAccount as $rows)
                <tr>
                    <td>{{ $rows->first()->ad_account_name }}<small>{{ $rows->first()->extraId() }}</small></td>
                    <td class="num">{{ $rows->count() }}</td>
                    <td class="num">{{ Money::usd((int) $rows->sum('dollar_cents')) }}</td>
                    <td class="num">{{ Money::in($vendor ? 'USDT' : 'BDT', (int) $rows->sum(fn ($e) => $vendor ? ($e->buyUsdt() ?? 0) : $e->sellTotal())) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p class="muted">Payments come off the combined total, not one ad account.</p>
@endif

@if ($showHistory ?? true)
<h2>Fund history</h2>
<div class="table" data-short>
    <table>
        <thead>
        <tr><th>Date / Ref</th><th>Ad account</th><th>Card</th><th class="num">Dollars</th><th class="num">Rate</th><th class="num">Amount</th><th>Status</th></tr>
        </thead>
        <tbody>
        @forelse ($entries as $entry)
            @php
                $rate = $vendor ? $entry->usdt_rate : $entry->sell_rate;
                $total = $vendor ? $entry->buyUsdt() : $entry->sellTotal();
            @endphp
            <tr>
                <td>{{ $entry->entry_date->format('d M Y') }}<small class="mono">{{ $entry->number() }}</small></td>
                <td>{{ $entry->ad_account_name }}<small>{{ $entry->extraId() }}</small></td>
                <td class="mono">{{ $vendor ? $entry->fullCard() : $entry->maskedCard() }}</td>
                <td class="num">{{ Money::usd($entry->dollar_cents) }}</td>
                <td class="num">{{ $rate === null ? 'Rate pending' : ($vendor ? Money::rate($rate) : Money::plain($rate)) }}</td>
                <td class="num">{{ $total === null ? '—' : Money::in($vendor ? 'USDT' : 'BDT', $total) }}@if ($vendor && $entry->showsFee())<small>includes {{ $entry->feePercent() }} fee</small>@endif</td>
                <td><span class="badge {{ $entry->status }}">{{ $entry->status }}</span></td>
            </tr>
        @empty
            <tr><td colspan="7">Nothing yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="pages">{{ $entries->links('partials.pager') }}</div>
@endif

@if ($showPayments ?? true)
<h2>Payments</h2>
<div class="table" data-short>
    <table>
        <thead><tr><th>Date</th><th>Method</th><th>Note</th><th class="num">Amount</th>@if ($canDelete)<th></th>@endif</tr></thead>
        <tbody>
        @forelse ($payments as $payment)
            <tr>
                <td>{{ $payment->paid_on->format('d M Y') }}</td>
                <td>{{ $payment->method }}</td>
                <td>{{ $payment->note }}</td>
                <td class="num">{{ Money::in($payment->currency, $payment->amount) }}</td>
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
@endif
