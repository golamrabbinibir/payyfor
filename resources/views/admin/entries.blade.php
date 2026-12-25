@extends('layouts.app')
@section('title', 'Add funds')
@section('section', 'Finance')
@section('content')
@php
    use App\Models\Entry;
    use App\Support\Money;
    $query = array_filter($filter, fn ($v) => $v !== '' && $v !== 'all');
    $url = fn (array $change) => route('admin.entries.index', array_filter($change + $filter, fn ($v) => $v !== '' && $v !== 'all'));
    $back = route('admin.entries.index', $query);
@endphp
<div class="head">
    <div><h1>Add funds</h1><p class="muted">Dollars added to ad accounts, with the card, supplier, ad account ID and BM ID.</p></div>
    <div class="buttons">
        <a class="btn outline" target="_blank" href="{{ route('admin.entries.report', $query) }}">@include('partials.icon', ['name' => 'download']) PDF report</a>
        <button class="outline" type="button" data-open="vendorPopup">@include('partials.icon', ['name' => 'user']) Add supplier</button>
        <button type="button" data-open="addPopup">@include('partials.icon', ['name' => 'plus']) Add funds</button>
    </div>
</div>

<div class="card band">
    <div class="metric"><small>Added · all time</small><b>{{ Money::usd($stats['dollars']) }}</b><span>{{ $stats['topups'] }} top-ups to {{ $stats['accounts'] }} ad accounts</span></div>
    <div class="metric"><small>Cards used</small><b>{{ $cards->count() }}</b><span>Cards from suppliers · all time</span></div>
    <div class="metric"><small>Refunded</small><b>{{ $counts['refund'] }}</b><span>{{ $counts['refund'] ? 'Not counted in totals' : 'Nothing refunded' }}</span></div>
    <div class="metric"><small>Average rate · all time</small><b>৳{{ Money::plain($stats['rate']) }}</b><span class="warn">{{ $counts['norate'] }} top-ups without a rate</span></div>
</div>

@if ($counts['norate'])
    <div class="card notice">
        <i>@include('partials.icon', ['name' => 'coins'])</i>
        <div><b>{{ $counts['norate'] }} top-ups have no rate yet</b><br><span class="muted">Add the taka rate so the average rate and the cost are right.</span></div>
        <a class="btn outline" href="{{ $url(['tab' => 'norate']) }}">Show them</a>
    </div>
@endif

<div class="card list">
    <div class="toolbar">
        <nav class="tabs">
            @foreach (['all' => 'All', 'done' => 'Done', 'refund' => 'Refund', 'norate' => 'No rate'] as $key => $label)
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
            <input name="q" value="{{ $filter['q'] }}" placeholder="Card number or last 4, account, BM ID, supplier">
        </form>
    </div>
    @include('admin.partials.entry-table')
</div>
<div class="pages">{{ $entries->links('partials.pager') }}</div>

<div class="two">
    <section class="card list">
        <h2>Cards from suppliers <span class="muted">Click a card for its full history</span></h2>
        <div class="table"><table>
            <thead><tr><th>Card</th><th>Supplier</th><th class="num">Top-ups</th><th class="num">Dollars</th></tr></thead>
            <tbody>
            @forelse ($cards as $c)
                <tr class="click" data-href="{{ route('admin.entries.index', $query + ['card' => Entry::cardKey($c['first']->card_number)]) }}">
                    <td><b class="mono">{{ Entry::cardType($c['first']->card_number) }} {{ $c['first']->maskedCard() }}</b><small>Last used {{ $c['first']->entry_date->format('d M') }}</small></td>
                    <td>{{ $c['first']->vendor->name }}</td>
                    <td class="num">{{ $c['count'] }}</td>
                    <td class="num"><b>{{ Money::usd($c['dollars']) }}</b></td>
                </tr>
            @empty
                <tr><td colspan="4">No cards yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
    <section class="card list">
        <h2>Suppliers <button class="outline small" type="button" data-open="vendorPopup">+ Add supplier</button></h2>
        <div class="table"><table>
            <tbody>
            @forelse ($vendorList as $v)
                <tr class="click" data-href="{{ route('admin.users.show', $v['user']) }}">
                    <td class="who"><i>{{ $v['user']->initials() }}</i><span><b>{{ $v['user']->name }}</b><small>{{ implode(' · ', array_filter([$v['user']->phone, $v['user']->hasLogin() ? $v['user']->email : null, $v['cards'] . ' cards'])) }}</small></span></td>
                    <td class="num"><b>{{ Money::usd($v['dollars']) }}</b><small>all time</small></td>
                </tr>
            @empty
                <tr><td>No suppliers yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
</div>

<section class="card list">
    <h2>By ad account <span class="muted">all time</span></h2>
    <div class="table"><table>
        <thead><tr><th>Ad account</th><th>Business Manager</th><th class="num">Top-ups</th><th class="num">Dollars</th></tr></thead>
        <tbody>
        @forelse ($byAccount as $a)
            <tr>
                <td><b>{{ $a['first']->ad_account_name }}</b><small>{{ $a['first']->extraId() }}</small></td>
                <td>{{ $a['first']->bm_name }}<small>{{ $a['first']->bm_id }}</small></td>
                <td class="num">{{ $a['count'] }}</td>
                <td class="num"><b>{{ Money::usd($a['dollars']) }}</b></td>
            </tr>
        @empty
            <tr><td colspan="4">Nothing yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>

{{-- Popups --}}
@if ($edit)
    <dialog data-show data-back="{{ $back }}">
        <div class="dhead"><div><h2>Edit top-up</h2><p>Reference {{ $edit->reference }}</p></div><button class="x" type="button" data-close>✕</button></div>
        @include('admin.partials.entry-fields', ['entry' => $edit, 'fid' => 'edit'])
    </dialog>
@endif

<dialog id="addPopup" @if (request('add') || ($errors->any() && old('_popup') === 'add')) data-show @endif>
    <div class="dhead"><div><h2>Add funds to an ad account</h2><p>Dollars added to a Meta ad account with a card from a supplier.</p></div><button class="x" type="button" data-close>✕</button></div>
    @if ($asked && $asked->note)<div class="info">Customer's note: {{ $asked->note }}</div>@endif
    @include('admin.partials.entry-fields', ['fid' => 'add', 'requestId' => $asked?->id, 'entry' => new Entry([
        'entry_date' => now(), 'status' => 'done',
        'card_number' => auth()->user()->allows('cards') ? $prefill?->card_number : null, 'vendor_id' => $prefill?->vendor_id,
    ] + ($asked ? [
        'client_id' => $asked->client_id, 'ad_account_id' => $asked->ad_account_id, 'ad_account_name' => $asked->ad_account_name,
        'dollar_cents' => $asked->dollar_cents, 'bm_name' => $last?->ad_account_id === $asked->ad_account_id ? $last->bm_name : null,
        'bm_id' => $last?->ad_account_id === $asked->ad_account_id ? $last->bm_id : null, 'sell_rate' => $last?->sell_rate,
    ] : []))])
</dialog>

<dialog id="vendorPopup" class="small-popup" @if (request('vendor')) data-show @endif>
    <div class="dhead"><div><h2>Add a supplier</h2><p>The person or company you buy dollars or ad cards from.</p></div><button class="x" type="button" data-close>✕</button></div>
    <form method="post" action="{{ route('admin.users.store', 'vendor') }}" id="vendorForm">
        @csrf
        <label>Supplier name<input name="name" placeholder="e.g. Rahat Dollar Point" required></label>
        <div class="pair">
            <label>Phone number <em>(optional)</em><input name="phone" placeholder="01XXX-XXXXXX"></label>
            <label>Email <em>(optional, needed for login)</em><input type="email" name="email" placeholder="name@example.com"></label>
        </div>
        <label>Note <em>(optional)</em><textarea name="note" rows="3" placeholder="How fast they are, limits, anything useful"></textarea></label>
        <p class="formerror" hidden></p>
        <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button>Add supplier</button></div>
    </form>
</dialog>

@if ($open)
    @include('admin.partials.entry-popup', ['entry' => $open])
@endif

@if ($cardRows->isNotEmpty())
    @php $first = $cardRows->first(); $counted = $cardRows->where('status', '!=', 'refund'); @endphp
    <dialog data-show data-back="{{ $back }}">
        <div class="dhead"><div><h2>{{ Entry::cardType($first->card_number) }} {{ $first->maskedCard() }}</h2><p class="mono">{{ $first->fullCard() }}</p></div><button class="x" type="button" data-close>✕</button></div>
        <dl>
            <div><dt>Total added</dt><dd>{{ Money::usd((int) $counted->sum('dollar_cents')) }}</dd></div>
            <div><dt>Top-ups</dt><dd>{{ $cardRows->count() }}</dd></div>
            <div><dt>Ad accounts</dt><dd>{{ $cardRows->unique('ad_account_id')->count() }}</dd></div>
            <div><dt>First used</dt><dd>{{ $cardRows->min('entry_date')->format('d M Y') }}</dd></div>
            <div><dt>Last used</dt><dd>{{ $cardRows->max('entry_date')->format('d M Y') }}</dd></div>
            <div><dt>Supplier</dt><dd>{{ $first->vendor->name }}</dd></div>
        </dl>
        <h3 class="caps">Every top-up with this card</h3>
        <div class="table"><table>
            <thead><tr><th>Date</th><th>Ad account</th><th>BM ID</th><th class="num">Dollars</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($cardRows as $row)
                <tr class="click" data-href="{{ route('admin.entries.index', $query + ['open' => $row->id]) }}">
                    <td>{{ $row->entry_date->format('d M') }}</td>
                    <td><b>{{ $row->ad_account_name }}</b><small>{{ $row->extraId() }}</small></td>
                    <td>{{ $row->bm_id }}</td>
                    <td class="num"><b>{{ Money::usd($row->dollar_cents) }}</b></td>
                    <td><span class="badge {{ $row->status }}">{{ $row->status }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <div class="actions">
            <a class="btn outline" href="{{ route('admin.entries.index', ['add' => 1, 'usecard' => Entry::cardKey($first->card_number)]) }}">+ Add funds with this card</a>
            <button type="button" data-close>Done</button>
        </div>
    </dialog>
@endif
@include('admin.partials.entry-script')
@endsection
