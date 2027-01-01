{{-- The bill list with tick boxes. The boxes belong to the form id="payForm" in the popup of the page. --}}
@php
    use App\Support\Money;
    $open = $bills->where('due', '>', 0);
    $vendor = ($currency ??= 'BDT') === 'USDT';
    $ticked = array_map('intval', (array) old('entry_ids', []));
@endphp
@if ($bills->count())
    @include('partials.bill-filter', ['currency' => $currency, 'default' => isset($makeBill) ? 'new' : ''])
@endif
<div class="card list" data-short>
    <h2>Bills <span class="muted">{{ $open->count() }} unpaid · {{ $bills->count() - $open->count() }} paid</span></h2>
    @php $sorted = $bills->sortByDesc(fn ($b) => [$b['due'] > 0, $b['entry']->entry_date, $b['entry']->id]); @endphp
    @forelse ($sorted as $bill)
        @php $entry = $bill['entry']; @endphp
        <div class="billrow" @if (isset($makeBill) && $made->contains(fn ($m) => in_array($bill['entry']->id, $m->newIds(), true))) data-billed="1" @elseif (isset($makeBill) && $bill['due'] > 0) data-full @endif data-usd="{{ $entry->dollar_cents }}" data-date="{{ $entry->entry_date->format('Y-m-d') }}" data-status="{{ $bill['status'] }}" data-total="{{ $bill['total'] }}" data-paid="{{ $bill['paid'] }}" data-due="{{ $bill['due'] }}" data-text="{{ $entry->ad_account_name }} {{ $entry->ad_account_id }} {{ $entry->card_last4 }} {{ $entry->number() }} {{ $entry->reference }}">
            <span class="pick">@if ($bill['due'] > 0 || isset($makeBill))<input type="checkbox" form="payForm" name="entry_ids[]" value="{{ $entry->id }}" class="billtick" data-due="{{ $bill['due'] }}" @checked(in_array($entry->id, $ticked, true)) aria-label="Select invoice {{ $entry->number() }} {{ $entry->reference }}">@else ✓ @endif</span>
            <button type="button" class="billopen" data-bill="bill-{{ $entry->id }}">
                <span><b>{{ $vendor ? 'Card ' . $entry->maskedCard() . ' · ' : '' }}{{ $entry->ad_account_name }}</b><small>{{ $entry->entry_date->format('d M Y') }} · {{ Money::usd($entry->dollar_cents) }}@if (! $vendor && $entry->card_last4) · Card {{ $entry->maskedCard() }}@endif @if (isset($makeBill) && ($on = $made->first(fn ($m) => in_array($entry->id, $m->newIds(), true)))) · {{ $on->number() }} @endif @if (in_array($entry->id, $checking, true)) · payment being checked @endif</small>@include('partials.paid-progress', ['total' => $bill['total'], 'due' => $bill['due'], 'history' => $bill['history'], 'currency' => $currency])</span>
                <span class="right"><b>{{ Money::in($currency, $bill['due'] > 0 ? $bill['due'] : $bill['total']) }}</b><span class="badge {{ ['paid' => 'done', 'partial' => 'pending', 'due' => 'off'][$bill['status']] }}">{{ $bill['status'] }}</span></span>
                <i aria-hidden="true">›</i>
            </button>
        </div>
    @empty
        <p class="muted nobill">No bills yet.</p>
    @endforelse
    @isset($makeBill)
        <p class="muted allbilled" hidden>Every due invoice already has a bill. Copy its link under <a href="#bills-made">Bills made</a>, or press <b>Due</b> to see them.</p>
        <div class="havebill" hidden>
            <div><b></b><small>This bill is already made. Send the same link.</small></div>
            <div class="linkrow"><input readonly onfocus="this.select()"><button type="button" data-copy-made>Copy link</button><a class="btn outline" target="_blank" rel="noopener">View</a></div>
        </div>
    @endisset
    @if ($open->count() || (isset($makeBill) && $bills->count()))
        <div class="paybar">
            <div><small class="picked">All unpaid bills</small><b class="pickedsum" data-all="{{ $open->sum('due') }}" data-unit="{{ $vendor ? ' USDT' : '' }}" data-sign="{{ $vendor ? '' : '৳' }}">{{ Money::in($currency, $open->sum('due')) }}</b></div>
            <div class="linkrow">
                @isset($makeBill)<button type="submit" class="light makebill" form="payForm" formaction="{{ $makeBill }}" formnovalidate>Make bill link</button>@endisset
                @unless (isset($makeBill))<button type="button" class="accent" data-open="payBills" data-fill>{{ $button }}</button>@endunless
            </div>
        </div>
    @endif
</div>
@foreach ($sorted as $bill)
    @php $entry = $bill['entry']; @endphp
    <dialog id="bill-{{ $entry->id }}" class="small-popup">
        <div class="dhead"><div><h2>Bill {{ $entry->number() }}</h2><p>{{ $entry->entry_date->format('d M Y') }}@if (in_array($entry->id, $checking, true)) · payment being checked @endif</p></div><button class="x" type="button" data-close>✕</button></div>
        <dl class="billdata">
            <dt>Ad account</dt><dd>{{ $entry->ad_account_name }}<small class="mono">{{ $entry->extraId() }}</small></dd>
            @if ($entry->card_last4)<dt>Card</dt><dd class="mono">{{ $entry->maskedCard() }}</dd>@endif
            <dt>Dollars</dt><dd>{{ Money::usd($entry->dollar_cents) }}</dd>
            <dt>Rate</dt><dd>{{ $vendor ? Money::rate($entry->usdt_rate) . ' USDT' : '৳' . Money::plain($entry->sell_rate) }}</dd>
            @if ($vendor && $entry->fee_rate)<dt>Fee</dt><dd>{{ $entry->feeText() }}</dd>@endif
            <dt>Bill</dt><dd>{{ Money::in($currency, $bill['total']) }}</dd>
            <dt>Paid</dt><dd class="good">{{ Money::in($currency, $bill['paid']) }}</dd>
            <dt>Due</dt><dd><b>{{ Money::in($currency, $bill['due']) }}</b></dd>
            <dt>Status</dt><dd><span class="badge {{ ['paid' => 'done', 'partial' => 'pending', 'due' => 'off'][$bill['status']] }}">{{ $bill['status'] }}</span></dd>
            <dt>Progress</dt><dd>@include('partials.paid-progress', ['total' => $bill['total'], 'due' => $bill['due'], 'history' => $bill['history'], 'currency' => $currency])</dd>
        </dl>
        <div class="actions">
            @unless ($vendor)<a class="btn outline" href="{{ url('/invoices/topup/'.$entry->id) }}">Invoice</a>@endunless
            @if ($bill['due'] > 0 && ! isset($makeBill))<button type="button" class="accent" data-payone="{{ $entry->id }}">{{ $button }}</button>@endif
        </div>
    </dialog>
@endforeach
<script>
(() => {
    document.querySelectorAll('[data-bill]').forEach(row => row.addEventListener('click', () => document.getElementById(row.dataset.bill).showModal()));
    document.querySelectorAll('[data-payone]').forEach(pay => pay.addEventListener('click', () => {
        // Pay just this bill: tick only it, then open the same payment popup as the main button.
        document.querySelectorAll('.billtick').forEach(t => { t.checked = t.value === pay.dataset.payone; t.dispatchEvent(new Event('change')); });
        pay.closest('dialog').close();
        document.querySelector('[data-fill]').click();
    }));
})();
</script>
@php
    $madeList = isset($makeBill) ? $made->map(fn ($m) => ['number' => $m->number(), 'url' => route('bill.made', $m->token), 'ids' => $m->newIds()])->values() : [];
@endphp
<script>
(() => {
    const ticks = [...document.querySelectorAll('.billtick')], sum = document.querySelector('.pickedsum');
    if (!sum) return;
    const have = document.querySelector('.havebill'), make = document.querySelector('.makebill'), pay = document.querySelector('[data-fill]');
    const made = @json($madeList);
    let nothing = false;
    const chosen = () => ticks.filter(t => t.checked);
    const total = () => chosen().length ? chosen().reduce((all, t) => all + Number(t.dataset.due), 0) : Number(sum.dataset.all);
    const show = () => {
        sum.textContent = sum.dataset.sign + (total() / 100).toLocaleString('en-US', { minimumFractionDigits: 2 }) + sum.dataset.unit;
        document.querySelector('.picked').textContent = chosen().length ? `${chosen().length} bill(s) selected` : 'All unpaid bills';
        // With a search that finds nothing, the buttons must not fall back to every bill.
        if (pay) pay.disabled = nothing || total() === 0;
        if (!make) return;
        // The same selection billed before: give its link instead of making it again.
        const key = chosen().map(t => Number(t.value)).sort((a, b) => a - b).join();
        const same = key && made.find(m => [...m.ids].sort((a, b) => a - b).join() === key);
        have.hidden = !same;
        // With nothing ticked the button bills what is new; when nothing is new there is nothing to make.
        const fresh = [...document.querySelectorAll('.billrow[data-date]')].some(r => !r.dataset.billed && r.dataset.status !== 'paid');
        document.querySelector('.allbilled').hidden = fresh || document.querySelector('[data-status-is].on')?.dataset.statusIs !== 'new';
        make.hidden = Boolean(same) || (!chosen().length && !fresh);
        make.disabled = nothing;
        if (same) {
            have.querySelector('b').textContent = same.number;
            have.querySelector('input').value = same.url;
            have.querySelector('a').href = same.url;
            have.querySelector('[data-copy-made]').textContent = 'Copy link';
        }
    };
    have?.querySelector('[data-copy-made]').addEventListener('click', async event => {
        const input = have.querySelector('input');
        input.select();
        try { await navigator.clipboard.writeText(input.value); } catch (e) { document.execCommand('copy'); }
        event.target.textContent = 'Copied';
    });
    ticks.forEach(t => t.addEventListener('change', show));
    document.addEventListener('bills-filtered', event => { nothing = event.detail.nothing; show(); });
    pay?.addEventListener('click', () => document.querySelector('#payForm [name=amount]').value = (total() / 100).toFixed(2));
    show();
})();
</script>
