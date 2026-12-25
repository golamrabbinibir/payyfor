{{-- How much of one top-up is paid, and on which days. $total and $due in poisha or USDT cents; $history from Billing. --}}
@php
    $percent = $due === 0 ? 100 : ($total > 0 ? (int) floor(($total - $due) * 100 / $total) : 0);
@endphp
<span class="progress {{ $percent === 100 ? 'full' : '' }}">
    <span class="track" style="display:block;height:5px;border-radius:99px;background:#ece7ea;overflow:hidden;max-width:240px;margin:5px 0 3px"><span style="display:block;height:100%;width:{{ $percent }}%;background:{{ $percent === 100 ? '#1f8f4a' : '#e08a1e' }}"></span></span>
    <small style="display:block"><strong>{{ $percent }}% paid</strong>@foreach ($history as $paid) · {{ \App\Support\Money::in($currency, $paid['amount']) }} on {{ $paid['date']->format('d M Y') }}@endforeach</small>
</span>
