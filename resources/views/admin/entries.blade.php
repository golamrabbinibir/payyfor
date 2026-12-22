@extends('layouts.app')
@section('title', 'Add funds')
@section('content')
@php
    use App\Support\Money;
    $url = fn (array $change) => route('admin.entries.index', array_filter($change + $filter, fn ($v) => $v !== '' && $v !== 'all'));
@endphp
<div class="head">
    <div><h1>Add funds</h1><p class="muted">Dollars added to ad accounts, with the card, vendor, ad account ID and BM ID.</p></div>
    <div class="no-print">
        <button class="light" type="button" onclick="window.print()">PDF report</button>
        <a class="btn light" href="{{ route('admin.users.index', 'vendor') }}">Add vendor</a>
        <button type="button" onclick="document.getElementById('addFunds').showModal()">+ Add funds</button>
    </div>
</div>

<div class="card band">
    <div class="metric"><small>Added · all time</small><b>{{ Money::usd($stats['dollars']) }}</b><span>{{ $stats['topups'] }} top-ups to {{ $stats['accounts'] }} ad accounts</span></div>
    <div class="metric"><small>Cards used</small><b>{{ $cards->count() }}</b><span>Cards from vendors · all time</span></div>
    <div class="metric"><small>Refunded</small><b>{{ $counts['refund'] }}</b><span>{{ $counts['refund'] ? 'Not counted in totals' : 'Nothing refunded' }}</span></div>
    <div class="metric"><small>Average buying rate · all time</small><b>৳{{ Money::plain($stats['rate']) }}</b><span>{{ $counts['norate'] }} top-ups without a rate</span></div>
</div>

@if ($counts['norate'])
    <div class="card notice no-print">
        <div><b>{{ $counts['norate'] }} top-ups have no buying rate yet</b><br><span class="muted">Add the rate so the average rate and the cost are right.</span></div>
        <a class="btn light" href="{{ $url(['tab' => 'norate']) }}">Show them</a>
    </div>
@endif

<div class="toolbar no-print">
    <nav class="tabs">
        @foreach (['all' => 'All', 'done' => 'Done', 'pending' => 'Pending', 'refund' => 'Refund', 'norate' => 'No rate'] as $key => $label)
            <a class="{{ $filter['tab'] === $key ? 'on' : '' }}" href="{{ $url(['tab' => $key]) }}">{{ $label }} <small>{{ $counts[$key] }}</small></a>
        @endforeach
    </nav>
    <form method="get">
        <input type="hidden" name="tab" value="{{ $filter['tab'] }}">
        <select name="period" onchange="this.form.submit()">
            @foreach (['all' => 'All time', 'today' => 'Today', 'month' => 'This month', 'last' => 'Last month'] as $key => $label)
                <option value="{{ $key }}" @selected($filter['period'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="bm" onchange="this.form.submit()">
            <option value="">Every BM</option>
            @foreach ($bms as $bm)<option @selected($filter['bm'] === $bm)>{{ $bm }}</option>@endforeach
        </select>
        <input name="q" value="{{ $filter['q'] }}" placeholder="Card number or last 4, account, BM ID, vendor">
    </form>
</div>

@include('admin.partials.entry-table')
<div class="pages">{{ $entries->links('partials.pager') }}</div>

<div class="two">
    <section>
        <h2>Cards from vendors <span class="muted">Click a card for its history</span></h2>
        <div class="table"><table>
            <thead><tr><th>Card</th><th>Vendor</th><th class="num">Top-ups</th><th class="num">Dollars</th></tr></thead>
            <tbody>
            @forelse ($cards as $c)
                <tr>
                    <td><a class="mono" href="{{ route('admin.entries.index', ['q' => $c['first']->card_last4]) }}">{{ \App\Models\Entry::cardType($c['first']->card_number) }} {{ $c['first']->maskedCard() }}</a><small>Last used {{ $c['first']->entry_date->format('d M') }}</small></td>
                    <td>{{ $c['first']->vendor->name }}</td>
                    <td class="num">{{ $c['count'] }}</td>
                    <td class="num">{{ Money::usd($c['dollars']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No cards yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
    <section>
        <h2>Vendors</h2>
        <div class="table"><table>
            <tbody>
            @forelse ($vendorList as $v)
                <tr>
                    <td><a href="{{ route('admin.users.show', $v['user']) }}">{{ $v['user']->name }}</a><small>{{ $v['user']->phone }} {{ $v['user']->email }} · {{ $v['cards'] }} cards</small></td>
                    <td class="num"><b>{{ Money::usd($v['dollars']) }}</b><small>all time</small></td>
                </tr>
            @empty
                <tr><td>No vendors yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
</div>

<h2>By ad account <span class="muted">all time</span></h2>
<div class="table"><table>
    <thead><tr><th>Ad account</th><th>Business Manager</th><th class="num">Top-ups</th><th class="num">Dollars</th></tr></thead>
    <tbody>
    @forelse ($byAccount as $a)
        <tr>
            <td>{{ $a['first']->ad_account_name }}<small>{{ $a['first']->ad_account_id }}</small></td>
            <td>{{ $a['first']->bm_name }}<small>{{ $a['first']->bm_id }}</small></td>
            <td class="num">{{ $a['count'] }}</td>
            <td class="num">{{ Money::usd($a['dollars']) }}</td>
        </tr>
    @empty
        <tr><td colspan="4">Nothing yet.</td></tr>
    @endforelse
    </tbody>
</table></div>

<dialog id="addFunds">
    <div class="head"><h2>Add funds to an ad account</h2><form method="dialog"><button class="light" aria-label="Close">✕</button></form></div>
    @include('admin.partials.entry-fields', ['entry' => new \App\Models\Entry(['entry_date' => now(), 'status' => 'done'])])
</dialog>
@if ($errors->any() && old('ad_account_id'))
    <script>document.getElementById('addFunds').showModal();</script>
@endif
@endsection
