{{-- What PayyFor owes this supplier, top-up by top-up. Never the customer or the selling rate. --}}
@php
    use App\Support\Money;
    $open = $bills->where('due', '>', 0)->reverse()->values();
    $done = $bills->where('due', 0)->reverse()->values();
    $tone = ['paid' => 'done', 'partial' => 'pending', 'due' => 'off'];
    $word = ['paid' => 'received', 'partial' => 'part received', 'due' => 'due'];
@endphp
@if ($totals['unrated'])
    <p class="info">{{ $totals['unrated'] }} top-up(s) are waiting for a rate. They are listed under Top-ups and get a bill once the rate is set.</p>
@endif
@if ($bills->count())
    @include('partials.bill-filter', ['currency' => 'USDT'])
@endif
@foreach (['Unpaid bills' => $open, 'Paid bills' => $done] as $title => $list)
    <div class="card list" data-short>
        <h2>{{ $title }} <span class="muted">{{ $list->count() }}@if ($list === $open && $list->count()) · {{ Money::usdt($list->sum('due')) }} due @endif</span></h2>
        @forelse ($list as $bill)
            @php $entry = $bill['entry']; @endphp
            <div class="billrow" data-usd="{{ $entry->dollar_cents }}" data-date="{{ $entry->entry_date->format('Y-m-d') }}" data-status="{{ $bill['status'] }}" data-total="{{ $bill['total'] }}" data-paid="{{ $bill['paid'] }}" data-due="{{ $bill['due'] }}" data-text="{{ $entry->card_last4 }} {{ $entry->number() }} {{ $entry->reference }}">
                <button type="button" class="billopen" data-open="bill-{{ $entry->id }}">
                    <span><b class="mono">Card {{ $entry->maskedCard() }}</b><small>{{ $entry->entry_date->format('d M Y') }} · {{ Money::usd($entry->dollar_cents) }}</small>@include('partials.paid-progress', ['total' => $bill['total'], 'due' => $bill['due'], 'history' => $bill['history'], 'currency' => 'USDT'])</span>
                    <span class="right"><b>{{ Money::usdt($bill['due'] > 0 ? $bill['due'] : $bill['total']) }}</b><span class="badge {{ $tone[$bill['status']] }}">{{ $word[$bill['status']] }}</span></span>
                    <i aria-hidden="true">›</i>
                </button>
            </div>
        @empty
            <p class="muted nobill">{{ $title === 'Unpaid bills' ? 'Nothing is due.' : 'No paid bills yet.' }}</p>
        @endforelse
    </div>
@endforeach
@if ($made->count())
    <div class="card list" data-short>
        <h2>Statements from PayyFor</h2>
        @foreach ($made as $item)
            @php $sum = $item->summary($bills); @endphp
            <div class="billrow">
                <a class="billopen" href="{{ route('bill.made', $item->token) }}">
                    <span><b>{{ $item->number() }}</b><small>{{ $item->created_at->timezone('Asia/Dhaka')->format('d M Y') }} · total {{ Money::usdt($sum['total']) }}</small></span>
                    <span class="right"><b>{{ Money::usdt($sum['due']) }}</b><small>due</small></span>
                    <i aria-hidden="true">›</i>
                </a>
            </div>
        @endforeach
    </div>
@endif
@foreach ($bills as $bill)
    @php $entry = $bill['entry']; @endphp
    <dialog id="bill-{{ $entry->id }}" class="small-popup">
        <div class="dhead"><div><h2>Bill {{ $entry->number() }}</h2><p>{{ $entry->entry_date->format('d M Y') }}</p></div><button class="x" type="button" data-close>✕</button></div>
        <dl class="billdata">
            <dt>Card</dt><dd class="mono">{{ $entry->fullCard() }}</dd>
            <dt>Dollars</dt><dd>{{ Money::usd($entry->dollar_cents) }}</dd>
            <dt>Rate</dt><dd>{{ Money::rate($entry->usdt_rate) }} USDT per $</dd>
            @if ($entry->showsFee())<dt>Fee</dt><dd>{{ $entry->feeText() }}</dd>@endif
            <dt>Bill</dt><dd>{{ Money::usdt($bill['total']) }}</dd>
            <dt>Received</dt><dd class="good">{{ Money::usdt($bill['paid']) }}</dd>
            <dt>Due</dt><dd><b>{{ Money::usdt($bill['due']) }}</b></dd>
            <dt>Status</dt><dd><span class="badge {{ $tone[$bill['status']] }}">{{ $word[$bill['status']] }}</span></dd>
        </dl>
    </dialog>
@endforeach
