{{-- Supplier side only: full card number, USDT rate and bill. Never taka, the customer, their ad account or the selling rate. --}}
@php use App\Support\Money; @endphp
<div class="card list" data-short>
    @forelse ($rows as $entry)
        <div class="billrow">
            <button type="button" class="billopen" data-open="sale-{{ $entry->id }}">
                <span><b class="mono">{{ $entry->fullCard() }}</b><small>{{ $entry->entry_date->format('d M Y') }}</small></span>
                <span class="right"><b>{{ Money::usd($entry->dollar_cents) }}</b><small>{{ $entry->status === 'refund' ? 'refunded' : ($entry->buyUsdt() === null ? 'rate pending' : Money::usdt($entry->buyUsdt())) }}</small></span>
                <i aria-hidden="true">›</i>
            </button>
        </div>
    @empty
        <p class="muted nobill">No top-ups yet.</p>
    @endforelse
</div>
@foreach ($rows as $entry)
    <dialog id="sale-{{ $entry->id }}" class="small-popup">
        <div class="dhead"><div><h2>Top-up {{ $entry->number() }}</h2><p>{{ $entry->entry_date->format('d M Y') }}</p></div><button class="x" type="button" data-close>✕</button></div>
        <dl class="billdata">
            <dt>Card</dt><dd class="mono">{{ $entry->fullCard() }}</dd>
            <dt>Dollars</dt><dd>{{ Money::usd($entry->dollar_cents) }}</dd>
            <dt>Rate</dt><dd>{{ $entry->usdt_rate === null ? 'Rate pending' : Money::rate($entry->usdt_rate) . ' USDT per $' }}</dd>
            @if ($entry->showsFee())
                @if ($entry->usdt_rate !== null)<dt>Total fund</dt><dd>{{ Money::usdt($entry->fundUsdt()) }}</dd>@endif
                <dt>Fee</dt><dd>{{ $entry->feeText() }}</dd>
            @endif
            <dt>Bill</dt><dd><b>{{ $entry->buyUsdt() === null ? '—' : Money::usdt($entry->buyUsdt()) }}</b></dd>
            <dt>Status</dt><dd><span class="badge {{ $entry->status }}">{{ $entry->status }}</span></dd>
        </dl>
    </dialog>
@endforeach
