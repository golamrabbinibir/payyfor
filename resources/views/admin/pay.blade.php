@extends('layouts.app')
@php
    use App\Support\Money;
    $supplier = $user->role === 'vendor';
    $cur = $user->currency();
    $title = $supplier ? 'Payment Send' : 'Payment In';
    $ticked = array_map('intval', (array) old('entry_ids', []));
    $tickedBills = array_map('intval', (array) old('bill_ids', []));
@endphp
@section('title', $title)
@section('section', 'Finance')
@section('content')
<div class="head">
    <div><h1>{{ $title }}</h1><p class="muted">{{ $supplier ? 'Money you send to' : 'Money received from' }} <b>{{ $user->name }}</b> · total due {{ Money::in($cur, $due) }}</p></div>
    <a class="btn outline" href="{{ route('admin.payments.index', $supplier ? ['role' => 'vendor'] : []) }}">Back</a>
</div>
<form method="post" action="{{ route('admin.payments.store', $user) }}" id="pickForm" data-sign="{{ $supplier ? '' : '৳' }}" data-unit="{{ $supplier ? ' USDT' : '' }}">
    @csrf
    <input type="hidden" name="pick" value="1">
    <section class="card">
        <label>Amount ({{ $supplier ? 'USDT' : '৳' }})<input name="amount" inputmode="decimal" value="{{ old('amount') }}" required autofocus></label>
        <div class="pair">
            <label>Date<input type="date" name="paid_on" value="{{ old('paid_on', now('Asia/Dhaka')->format('Y-m-d')) }}" required></label>
            <label>Method<select name="method">@foreach ($supplier ? \App\Models\Payment::USDT_METHODS : \App\Models\Payment::METHODS as $method)<option @selected(old('method') === $method)>{{ $method }}</option>@endforeach</select></label>
        </div>
        @unless ($supplier)
            <label>Which bank <em>(optional)</em><select name="bank_account_id"><option value="">—</option>@foreach ($banks as $bank)<option value="{{ $bank->id }}" @selected(old('bank_account_id') == $bank->id)>{{ $bank->label() }}</option>@endforeach</select></label>
        @endunless
        <label>Note<input name="note" maxlength="255" value="{{ old('note') }}"></label>
    </section>

    <section class="card list">
        <h2>Select the bill</h2>
        @foreach ($made as $row)
            <label class="payrow">
                <input type="checkbox" name="bill_ids[]" value="{{ $row['bill']->id }}" data-dues="{{ $row['dues']->toJson() }}" @checked(in_array($row['bill']->id, $tickedBills, true))>
                <span><b>{{ $row['bill']->number() }}</b><small>{{ $row['bill']->created_at->timezone('Asia/Dhaka')->format('d M Y') }} · total {{ Money::in($cur, $row['total']) }}</small><small class="after"></small></span>
                <span class="right"><b>{{ Money::in($cur, $row['due']) }}</b><small>due</small></span>
            </label>
        @endforeach
        @foreach ($loose as $bill)
            @php $entry = $bill['entry']; @endphp
            <label class="payrow">
                <input type="checkbox" name="entry_ids[]" value="{{ $entry->id }}" data-dues="{{ json_encode([$entry->id => $bill['due']]) }}" @checked(in_array($entry->id, $ticked, true))>
                <span><b>{{ $supplier ? 'Card ' . $entry->maskedCard() : $entry->ad_account_name }}</b><small>{{ $entry->entry_date->format('d M Y') }} · {{ Money::usd($entry->dollar_cents) }} · total {{ Money::in($cur, $bill['total']) }}</small><small class="after"></small></span>
                <span class="right"><b>{{ Money::in($cur, $bill['due']) }}</b><small>due</small></span>
            </label>
        @endforeach
        @if (! $made->count() && ! $loose->count())
            <p class="muted nobill">Nothing is due. Money saved now stays as an advance.</p>
        @endif
        <div class="paybar">
            <div><small>Selected due</small><b id="picked">—</b><p class="muted" id="result"></p></div>
            <button class="accent" id="savePay">Save {{ $title }}</button>
        </div>
    </section>
</form>
<script>
(() => {
    const form = document.getElementById('pickForm'), ticks = [...form.querySelectorAll('[data-dues]')];
    const money = n => form.dataset.sign + (n / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + form.dataset.unit;
    const dues = tick => Object.entries(JSON.parse(tick.dataset.dues)).map(([id, due]) => [Number(id), due]);
    const everything = new Map(ticks.flatMap(dues));
    const show = () => {
        const amount = Math.round((parseFloat(form.elements.amount.value) || 0) * 100);
        const chosen = new Map(ticks.filter(t => t.checked).flatMap(dues));
        const total = [...chosen.values()].reduce((a, b) => a + b, 0);
        let left = amount;
        const paid = new Set();
        // A top-up can sit on two bills, so it is only counted once.
        ticks.forEach(tick => {
            const note = tick.closest('.payrow').querySelector('.after');
            note.textContent = ''; note.className = 'after';
            if (!tick.checked || !amount) return;
            let take = 0, rest = 0;
            dues(tick).forEach(([id, due]) => {
                if (paid.has(id)) return;
                paid.add(id);
                const now = Math.min(left, due);
                left -= now; take += now; rest += due - now;
            });
            note.textContent = rest > 0 ? `Paid now ${money(take)} · still due ${money(rest)}` : `Fully paid (${money(take)})`;
            note.classList.add(rest > 0 ? 'warn' : 'good');
        });
        document.getElementById('picked').textContent = money(total);
        const result = document.getElementById('result'), more = amount > total && chosen.size < everything.size;
        const nothing = everything.size > 0 && chosen.size === 0;
        result.textContent = !amount ? 'Type the amount.'
            : nothing ? 'Select the bill this money is for.'
            : more ? `${money(amount - total)} is left over. Select another bill.`
            : amount > total ? `${money(amount - total)} stays as an advance.`
            : amount < total ? `${money(total - amount)} will still be due.` : 'The selected bills will be fully paid.';
        result.className = more || nothing ? 'warn' : 'muted';
        document.getElementById('savePay').disabled = !amount || nothing || more;
    };
    form.addEventListener('input', show);
    form.addEventListener('change', show);
    show();
})();
</script>
@endsection
