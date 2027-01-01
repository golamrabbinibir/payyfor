@php use App\Support\Money; @endphp
<div class="card recent" data-short>
    @forelse ($rows as $payment)
        <div class="payline">
            <i>↓</i>
            <span><b>{{ $payment->method }}</b><small>{{ $payment->paid_on->format('d M Y') }}@if ($payment->note) · {{ $payment->note }}@endif</small></span>
            <b class="good">{{ Money::usdt($payment->amount) }}</b>
        </div>
    @empty
        <p class="muted nobill">No payments yet.</p>
    @endforelse
</div>
