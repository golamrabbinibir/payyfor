@extends('layouts.app')
@section('title', 'Treasury')
@section('section', 'Finance')
@section('content')
@php
    use App\Support\Money;
    $signed = fn (int $v) => ($v < 0 ? '−' : '') . Money::taka(abs($v));
    // Points of a series across a 600 x 200 drawing.
    $xy = function (array $values, int $min, int $max) {
        $n = count($values);
        return collect(array_values($values))->map(fn ($v, $i) => [
            $n > 1 ? round(30 + $i * 540 / ($n - 1), 1) : 300,
            round(180 - ($v - $min) * 160 / max(1, $max - $min), 1),
        ]);
    };
    $path = fn ($points) => $points->map(fn ($p) => $p[0] . ',' . $p[1])->implode(' ');
    $profits = $months->pluck('earned')->all();
    $costs = $months->pluck('costs')->all();
    $top = max(1, ...$profits, ...$costs);
    $low = min(0, ...$profits);
    $profitPts = $xy($profits, $low, $top);
    $costPts = $xy($costs, $low, $top);
    $balances = $months->pluck('balance')->all();
    $balancePts = $xy($balances, min(0, ...$balances), max(1, ...$balances));
    $flow = $months->map(fn ($m) => ['in' => ($m['finished'] ? max(0, $m['final']) : 0) + $m['added'], 'out' => ($m['finished'] ? max(0, -$m['final']) : 0) + $m['withdrawn']]);
    $flowTop = max(1, ...$flow->pluck('in')->all(), ...$flow->pluck('out')->all());
    $spent = [...$byType->all(), 'kept' => max(0, $result)];
    $whole = max(1, array_sum($spent));
    $colors = ['salary' => '#3b5bdb', 'expense' => '#d9621e', 'subscription' => '#a9a6b8', 'kept' => '#1f8f55'];
    $names = ['salary' => 'Salaries', 'expense' => 'Expenses', 'subscription' => 'Subscriptions', 'kept' => 'Kept'];
    $at = 0;
    $slices = [];
    foreach ($spent as $key => $value) {
        $to = $at + $value * 100 / $whole;
        $slices[] = $colors[$key] . ' ' . round($at, 2) . '% ' . round($to, 2) . '%';
        $at = $to;
    }
    $gauge = max(0, min(100, $kept));
    $finishedCount = $months->where('finished', true)->count();
    $running = $months->last();
@endphp
<div class="head">
    <div><h1>Treasury</h1><p class="muted">How much money the business has: the opening total, each month's final result, and withdrawals.</p></div>
    <div class="buttons">
        <a class="btn outline" href="{{ route('admin.report') }}">Profit &amp; report</a>
        <form method="post" action="{{ route('admin.treasury.lock') }}">@csrf<button class="outline">🔒 Lock</button></form>
        <button class="outline" type="button" onclick="window.print()">PDF report</button>
        <button class="outline" type="button" data-open="addMoney">+ Add money</button>
        <button type="button" data-open="takeMoney">Withdraw</button>
    </div>
</div>
@unless ($start)
    <div class="card notice"><div><b>Set the opening total</b><br><span class="muted">How much money the business had on the day you start counting.</span></div><button type="button" data-open="startMoney">Set opening total</button></div>
@endunless

<div class="treasury">
    <div>
        <div class="tiles three">
            <div class="tile blue"><small>Treasury now</small><b>{{ $signed($now) }}</b><small>@if ($start)Started with {{ Money::taka($start->amount) }} on {{ $start->moved_on->format('d M Y') }} <button type="button" class="linkbtn" data-open="startMoney">change</button>@else No opening total yet @endif</small></div>
            <div class="tile {{ $result < 0 ? 'red' : 'green' }}"><small>Monthly results</small><b class="{{ $result < 0 ? 'warn' : 'good' }}">{{ $signed($result) }}</b><small>{{ $finishedCount }} finished month(s) added</small></div>
            <div class="tile orange"><small>Withdrawn</small><b>{{ Money::taka($withdrawn) }}</b><small>{{ $moves->where('type', 'withdraw')->count() }} withdrawal(s)</small></div>
        </div>
        <section class="card chartcard">
            <div class="charthead"><div><h2>Profit and costs</h2><p class="muted">Each month, worked out from PayyFor</p></div><span class="legend"><i style="background:#3b5bdb"></i>Profit <i style="background:#1b1830"></i>Costs</span></div>
            <svg viewBox="0 0 600 215" role="img" aria-label="Profit and costs by month">
                <line x1="30" x2="570" y1="180" y2="180" class="grid"/><line x1="30" x2="570" y1="100" y2="100" class="grid"/><line x1="30" x2="570" y1="20" y2="20" class="grid"/>
                <polyline points="{{ $path($profitPts) }}" class="ln profit"/>
                <polyline points="{{ $path($costPts) }}" class="ln cost"/>
                @foreach ($months->values() as $i => $m)
                    <circle cx="{{ $profitPts[$i][0] }}" cy="{{ $profitPts[$i][1] }}" r="4" fill="#3b5bdb"><title>{{ $m['label'] }} profit {{ $signed($m['earned']) }}</title></circle>
                    <circle cx="{{ $costPts[$i][0] }}" cy="{{ $costPts[$i][1] }}" r="4" fill="#1b1830"><title>{{ $m['label'] }} costs {{ Money::taka($m['costs']) }}</title></circle>
                    <text x="{{ $profitPts[$i][0] }}" y="208">{{ $m['short'] }}</text>
                @endforeach
            </svg>
        </section>
    </div>
    <div>
        <section class="card gaugecard">
            <h2>Profit kept</h2><p class="muted">{{ $finishedCount }} finished month(s)</p>
            <svg viewBox="0 0 200 112" role="img" aria-label="{{ $kept }} percent of the profit kept">
                <path d="M20 100a80 80 0 01160 0" pathLength="100" class="arc"/>
                <path d="M20 100a80 80 0 01160 0" pathLength="100" class="arc on" stroke-dasharray="{{ $gauge }} 100"/>
                <text x="100" y="88" class="big">{{ $kept }}%</text><text x="100" y="106">of the profit kept</text>
            </svg>
            <div class="split"><div><small>Profit</small><strong>{{ $signed($earned) }}</strong></div><div><small>Kept</small><strong>{{ $signed($result) }}</strong></div></div>
        </section>
        <section class="card attention">
            <h2>Needs attention</h2>
            <div><b>{{ $running['label'] }} is not finished</b><small>So far {{ $signed($running['final']) }} (costs {{ Money::taka($running['costs']) }}). It is added when the month ends.</small><a class="btn small" href="{{ route('admin.report', ['month' => $running['month']]) }}">Open report</a></div>
            @foreach ($months->where('finished', true)->reverse() as $m)
                @if ($m['final'] < 0)
                    <div class="bad"><b>{{ $m['label'] }} took {{ Money::taka(-$m['final']) }} out</b><small>Its costs were more than its profit.</small></div>
                @elseif (! $m['checked'] && ($m['count'] || $m['items']->count()))
                    <div><b>{{ $m['label'] }} is not checked yet</b><a class="btn small outline" href="{{ route('admin.report', ['month' => $m['month']]) }}">Check it</a></div>
                @endif
            @endforeach
        </section>
    </div>
</div>

<div class="trio">
    <section class="card">
        <div class="charthead"><div><h2>Money in and out</h2><p class="muted">Results, money added, withdrawals</p></div><span class="legend"><i style="background:#3b5bdb"></i>In <i style="background:#1b1830"></i>Out</span></div>
        <div class="bars">
            @foreach ($months->values() as $i => $m)
                <div title="{{ $m['label'] }}: in {{ Money::taka($flow->values()[$i]['in']) }}, out {{ Money::taka($flow->values()[$i]['out']) }}">
                    <span><i class="in" style="height:{{ round($flow->values()[$i]['in'] * 100 / $flowTop) }}%"></i><i class="out" style="height:{{ round($flow->values()[$i]['out'] * 100 / $flowTop) }}%"></i></span><small>{{ $m['short'] }}</small>
                </div>
            @endforeach
        </div>
    </section>
    <section class="card">
        <h2>Where the profit went</h2><p class="muted">Finished months</p>
        <div class="donut" style="background:{{ array_sum($spent) ? 'conic-gradient(' . implode(',', $slices) . ')' : '#eeedf4' }}"></div>
        @foreach ($spent as $key => $value)
            <div class="line"><span><i class="dot" style="background:{{ $colors[$key] }}"></i>{{ $names[$key] }}</span><span>{{ Money::taka($value) }}</span></div>
        @endforeach
    </section>
    <section class="card chartcard">
        <h2>Treasury over time</h2><p class="muted">At the end of each month</p>
        <svg viewBox="0 0 600 215" role="img" aria-label="Treasury over time">
            <polygon points="{{ $balancePts->first()[0] }},180 {{ $path($balancePts) }} {{ $balancePts->last()[0] }},180" class="area"/>
            <polyline points="{{ $path($balancePts) }}" class="ln profit"/>
            @foreach ($months->values() as $i => $m)
                <circle cx="{{ $balancePts[$i][0] }}" cy="{{ $balancePts[$i][1] }}" r="6" fill="#3b5bdb"><title>{{ $m['label'] }}: {{ $signed($m['balance']) }}</title></circle>
                <text x="{{ $balancePts[$i][0] }}" y="208">{{ $m['short'] }}</text>
            @endforeach
        </svg>
    </section>
</div>

<div class="card list">
    <h2>Money added and withdrawn</h2>
    <div class="table"><table>
        <thead><tr><th>Date</th><th>Type</th><th>Note</th><th class="num">Amount</th><th></th></tr></thead>
        <tbody>
        @forelse ($moves as $move)
            <tr>
                <td>{{ $move->moved_on->format('d M Y') }}</td><td>{{ $move->type === 'add' ? 'Added' : 'Withdrawn' }}</td><td>{{ $move->note ?: '—' }}</td>
                <td class="num"><b class="{{ $move->type === 'add' ? 'good' : 'warn' }}">{{ $move->type === 'add' ? '+' : '−' }}{{ Money::taka($move->amount) }}</b></td>
                <td class="num"><form method="post" action="{{ route('admin.treasury.destroy', $move) }}" onsubmit="return confirm('Remove this line?')">@csrf @method('delete')<button class="linkbtn">Remove</button></form></td>
            </tr>
        @empty
            <tr><td colspan="5">Nothing yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

@foreach (['startMoney' => ['start', 'Opening total', 'Save'], 'addMoney' => ['add', 'Add money', 'Add'], 'takeMoney' => ['withdraw', 'Withdraw money', 'Withdraw']] as $id => [$type, $title, $action])
    <dialog id="{{ $id }}" class="small-popup" @if ($errors->any() && old('type') === $type) data-show @endif>
        <div class="dhead"><div><h2>{{ $title }}</h2></div><button class="x" type="button" data-close>✕</button></div>
        <form method="post" action="{{ route('admin.treasury.store') }}">
            @csrf <input type="hidden" name="type" value="{{ $type }}">
            <div class="pair">
                <label>Amount (৳)<input name="amount" inputmode="decimal" required></label>
                <label>Date<input type="date" name="moved_on" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required></label>
            </div>
            <label>Note <em>(optional)</em><input name="note" maxlength="200"></label>
            <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button>{{ $action }}</button></div>
        </form>
    </dialog>
@endforeach
@endsection
