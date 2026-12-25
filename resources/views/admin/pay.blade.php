@extends('layouts.app')
@php
    use App\Support\Money;
    $supplier = $user->role === 'vendor';
    $cur = $user->currency();
    $title = $supplier ? 'Payment Send' : 'Payment In';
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
        <h2>This money will pay <span class="muted">oldest due first, on its own</span></h2>
        @forelse ($open as $bill)
            @php $entry = $bill['entry']; @endphp
            <div class="payrow" data-due="{{ $bill['due'] }}">
                <span><b>{{ $supplier ? 'Card ' . $entry->maskedCard() : $entry->ad_account_name }}</b><small>{{ $entry->entry_date->format('d M Y') }} · {{ $entry->reference }} · {{ Money::usd($entry->dollar_cents) }}</small><small class="after"></small></span>
                <span class="right"><b>{{ Money::in($cur, $bill['due']) }}</b><small>due</small></span>
            </div>
        @empty
            <p class="muted nobill">Nothing is due. Money saved now stays as an advance.</p>
        @endforelse
        <div class="paybar">
            <div><small>Total due</small><b>{{ Money::in($cur, $due) }}</b><p class="muted" id="result"></p></div>
            <button class="accent" id="savePay">Save {{ $title }}</button>
        </div>
    </section>
</form>
<script>
(() => {
    const form = document.getElementById('pickForm'), rows = [...form.querySelectorAll('[data-due]')];
    const money = n => form.dataset.sign + (n / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + form.dataset.unit;
    const total = rows.reduce((all, row) => all + Number(row.dataset.due), 0);
    const show = () => {
        const amount = Math.round((parseFloat(form.elements.amount.value) || 0) * 100);
        let left = amount;
        rows.forEach(row => {
            const due = Number(row.dataset.due), now = Math.min(left, due), note = row.querySelector('.after');
            left -= now;
            note.textContent = !now ? '' : now < due ? `Paid now ${money(now)} · still due ${money(due - now)}` : 'Fully paid';
            note.className = 'after ' + (now < due ? 'warn' : 'good');
        });
        document.getElementById('result').textContent = !amount ? 'Type the amount.'
            : amount > total ? `${money(amount - total)} stays as an advance.`
            : amount < total ? `${money(total - amount)} will still be due.` : 'Everything will be fully paid.';
        document.getElementById('savePay').disabled = !amount;
    };
    form.addEventListener('input', show);
    show();
})();
</script>
@endsection
