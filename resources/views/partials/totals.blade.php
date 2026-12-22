@php use App\Support\Money; @endphp
<div class="stats">
    <div class="card stat"><small>Total dollars</small><b>{{ Money::usd($totals['dollars']) }}</b></div>
    <div class="card stat"><small>Total bill</small><b>{{ Money::taka($totals['billed']) }}</b></div>
    <div class="card stat"><small>Paid</small><b>{{ Money::taka($totals['paid']) }}</b></div>
    <div class="card stat"><small>{{ $totals['due'] < 0 ? 'Advance' : 'Due' }}</small><b>{{ Money::taka(abs($totals['due'])) }}</b></div>
    @if ($totals['unrated'])
        <div class="card stat"><small>Rate pending (not in bill)</small><b>{{ $totals['unrated'] }}</b></div>
    @endif
</div>
