@extends('layouts.app')
@section('title', 'Profit & report')
@section('section', 'Finance')
@section('content')
@include('admin.partials.treasury-tabs')
@php
    use App\Models\CostItem;
    use App\Support\Money;
    $signed = fn (int $v) => ($v < 0 ? '−' : '') . Money::taka(abs($v));
    $done = $checked->has($chosen);
    $kept = $report['earned'] > 0 ? max(0, (int) round($report['final'] * 100 / $report['earned'])) : 0;
    $whole = max(1, $report['costs'] + max(0, $report['final']));
    $parts = ['salary' => $report['byType']['salary'], 'expense' => $report['byType']['expense'], 'subscription' => $report['byType']['subscription'], 'kept' => max(0, $report['final'])];
    $names = ['salary' => 'Salaries', 'expense' => 'Expenses', 'subscription' => 'Subscriptions', 'kept' => 'Kept'];
    $copy = implode("\n", [
        'PayyFor final report · ' . $report['label'],
        'Profit on dollars: ' . $signed($report['profit']),
        'Other income: ' . Money::taka($report['byType']['income']),
        'Salaries: ' . Money::taka($report['byType']['salary']),
        'Expenses: ' . Money::taka($report['byType']['expense']),
        'Subscriptions: ' . Money::taka($report['byType']['subscription']),
        'Final result: ' . $signed($report['final']),
    ]);
@endphp
<div class="head">
    <div><h1>Profit &amp; report</h1><p class="muted">Profit on dollars, minus every cost of the month, gives the final result.</p></div>
    <div class="buttons"><a class="btn outline" href="{{ route('admin.treasury') }}">Treasury</a> <a class="btn outline" href="{{ route('admin.report.details') }}">By client / supplier</a> <button type="button" data-open="addItem">+ Add cost or income</button></div>
</div>
<div class="tiles">
    <div class="tile green"><small>Profit on dollars</small><b>{{ $signed($report['profit']) }}</b><small>{{ $report['label'] }}</small></div>
    <div class="tile orange"><small>All costs</small><b>{{ Money::taka($report['costs']) }}</b><small>Salaries, expenses, subscriptions</small></div>
    <div class="tile {{ $report['final'] < 0 ? 'red' : 'green' }}"><small>Final result</small><b class="{{ $report['final'] < 0 ? 'warn' : 'good' }}">{{ $signed($report['final']) }}</b><small>{{ $done ? 'Checked' : 'Not checked yet' }}</small></div>
    <div class="tile blue"><small>Last 6 months</small><b>{{ $signed((int) $months->sum('final')) }}</b><small>Final results together</small></div>
</div>
<h2 class="monthhead">Monthly final report</h2>
<div class="months">
    @foreach ($months as $key => $m)
        @php $active = $m['count'] || $m['items']->count(); @endphp
        <a class="card month {{ $key === $chosen ? 'on' : '' }}" href="{{ route('admin.report', ['month' => $key]) }}#final">
            <span class="top"><small>{{ $m['label'] }}</small><span class="badge {{ ! $active ? '' : ($checked->has($key) ? 'done' : 'pending') }}">{{ ! $active ? 'no activity' : ($checked->has($key) ? 'checked' : 'to check') }}</span></span>
            <b class="{{ $m['final'] < 0 ? 'warn' : '' }}">{{ $signed($m['final']) }}</b>
            <small>Profit {{ $signed($m['profit']) }} · costs {{ Money::taka($m['costs']) }}</small>
            @php $base = max(1, $m['costs'] + max(0, $m['final'])); @endphp
            <span class="split-bar">@foreach (['salary', 'expense', 'subscription'] as $t)<i class="{{ $t }}" style="width:{{ round($m['byType'][$t] * 100 / $base, 2) }}%"></i>@endforeach<i class="kept" style="width:{{ round(max(0, $m['final']) * 100 / $base, 2) }}%"></i></span>
            <small>{{ $m['earned'] > 0 ? max(0, (int) round($m['final'] * 100 / $m['earned'])) : 0 }}% of the profit kept</small>
        </a>
    @endforeach
</div>

<section class="card final" id="final">
    <div class="finalhead">
        <div><small class="caps">Final report</small><h2>{{ $report['label'] }}</h2></div>
        <div class="buttons">
            @unless ($done)
                <form method="post" action="{{ route('admin.report.check') }}">@csrf<input type="hidden" name="month" value="{{ $chosen }}"><button class="outline">✓ Mark as checked</button></form>
            @endunless
            <button class="outline" type="button" data-copy="{{ $copy }}">Copy report</button>
            <button class="outline" type="button" onclick="window.print()">PDF</button>
        </div>
    </div>
    <div class="finalgrid">
        <div class="working">
            <p class="caps">How the profit is worked out</p>
            <div class="line"><span><b>1. Dollar buying</b><small>{{ Money::usdt($report['usdtTotal']) }} to suppliers · 1 USDT = {{ Money::taka($report['usdtPrice']) }} on average</small></span><span>{{ Money::taka($report['buyRate']) }} per $</span></div>
            <div class="line"><span><b>2. Dollars sold to clients</b><small>{{ Money::usd($report['costedDollars']) }} for {{ Money::taka($report['sales']) }}, refunds left out</small></span><span>{{ Money::taka($report['sellRate']) }} per $</span></div>
            <div class="line"><span>Gain per dollar<small>average selling price minus average buying price</small></span><span>{{ $signed($report['sellRate'] - $report['buyRate']) }}</span></div>
            <div class="line total"><span><b>Profit or loss on dollars</b><small>sales {{ Money::taka($report['sales']) }} − cost {{ Money::taka($report['cost']) }}</small></span><b class="{{ $report['profit'] < 0 ? 'warn' : 'good' }}">{{ $signed($report['profit']) }}</b></div>
            @if ($report['pending'])
                <p class="info">{{ $report['pending'] }} top-up(s) have no cost rate yet, so they are not counted. Add the rate from Add funds → No rate.</p>
            @endif
            @foreach (CostItem::TYPES as $type => $label)
                @php $rows = $report['items']->where('type', $type); @endphp
                <div class="line group"><span><b>{{ $label }}</b></span><b>{{ $type === 'income' ? '+' : '−' }}{{ Money::taka($report['byType'][$type]) }}</b></div>
                @foreach ($rows as $item)
                    <div class="line sub">
                        <span>{{ $item->title }}<small>{{ $item->spent_on->format('d M') }}</small></span>
                        <span>{{ Money::taka($item->amount) }}
                            <form class="inline" method="post" action="{{ route('admin.report.items.destroy', $item) }}" onsubmit="return confirm('Remove this line?')">@csrf @method('delete')<button class="linkbtn" aria-label="Remove {{ $item->title }}">✕</button></form>
                        </span>
                    </div>
                @endforeach
            @endforeach
            <div class="line result {{ $report['final'] < 0 ? 'loss' : '' }}"><span><b>Final result</b><small>{{ $kept }}% of the profit kept</small></span><b>{{ $signed($report['final']) }}</b></div>
        </div>
        <div>
            <p class="caps">Where the profit went</p>
            <div class="split-bar">@foreach ($parts as $key => $value)<i class="{{ $key }}" style="width:{{ round($value * 100 / $whole, 2) }}%"></i>@endforeach</div>
            @foreach ($parts as $key => $value)
                <div class="line"><span><i class="dot {{ $key }}"></i>{{ $names[$key] }}</span><span>{{ Money::taka($value) }} <small class="inline">{{ (int) round($value * 100 / $whole) }}%</small></span></div>
            @endforeach
        </div>
    </div>
</section>

<dialog id="addItem" class="small-popup" @if ($errors->any()) data-show @endif>
    <div class="dhead"><div><h2>Add cost or income</h2><p>It counts in the month of the date you give.</p></div><button class="x" type="button" data-close>✕</button></div>
    <form method="post" action="{{ route('admin.report.items.store') }}">
        @csrf
        <label>Type<select name="type">@foreach (CostItem::TYPES as $type => $label)<option value="{{ $type }}" @selected(old('type', 'expense') === $type)>{{ $label }}</option>@endforeach</select></label>
        <label>What for<input name="title" value="{{ old('title') }}" maxlength="150" placeholder="e.g. Office rent" required></label>
        <div class="pair">
            <label>Amount (৳)<input name="amount" inputmode="decimal" value="{{ old('amount') }}" required></label>
            <label>Date<input type="date" name="spent_on" value="{{ old('spent_on', $chosen === today()->format('Y-m') ? today()->toDateString() : $chosen . '-01') }}" required></label>
        </div>
        <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button>Save</button></div>
    </form>
</dialog>
<script>
document.querySelector('[data-copy]').addEventListener('click', event => {
    const button = event.currentTarget;
    navigator.clipboard.writeText(button.dataset.copy).then(() => button.textContent = 'Copied', () => alert(button.dataset.copy));
});
</script>
@endsection
