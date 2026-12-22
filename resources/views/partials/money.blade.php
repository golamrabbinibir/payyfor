@php use App\Support\Money; $cur = $tone === 'out' ? 'USDT' : 'BDT'; @endphp
<section class="card moneycard {{ $tone }}">
    <div class="moneyhead"><div><small>{{ $title }}</small><span>{{ $sub }}</span></div>@if ($link)<a class="btn outline small" href="{{ $link }}">Open</a>@endif</div>
    <b class="big">{{ Money::in($cur, $data['due']) }}</b>
    @include('partials.bar', ['paid' => $data['paid'], 'billed' => $data['billed']])
    <div class="split">
        <div><small>Total bill</small><strong>{{ Money::in($cur, $data['billed']) }}</strong></div>
        <div><small>{{ $paidLabel }}</small><strong class="good">{{ Money::in($cur, $data['paid']) }}</strong></div>
    </div>
</section>
