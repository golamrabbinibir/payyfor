{{-- Search over the rows carrying data-date on this page, with totals of what is shown. Amounts are poisha or USDT cents. --}}
@php $usdt = ($currency ?? 'BDT') === 'USDT'; $first = $default ?? ''; @endphp
<section class="card billfilter" data-sign="{{ $usdt ? '' : '৳' }}" data-unit="{{ $usdt ? ' USDT' : '' }}" data-default="{{ $first }}">
    <div class="bigsearch">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 19a8 8 0 100-16 8 8 0 000 16zM21 21l-4.3-4.3"/></svg>
        <input type="search" data-filter="text" placeholder="Search by name, card or invoice number" aria-label="Search bills">
    </div>
    <div class="filterbar">
        <div class="seg" role="group" aria-label="Status">
            @foreach (($first === 'new' ? ['new' => 'New'] : []) + ['open' => 'Due', 'paid' => 'Paid', '' => 'All'] as $value => $label)
                <button type="button" data-status-is="{{ $value }}" class="{{ $value === $first ? 'on' : '' }}">{{ $label }}</button>
            @endforeach
        </div>
        <div class="seg" role="group" aria-label="Period">
            <button type="button" data-range="today">Today</button>
            <button type="button" data-range="week">7 days</button>
            <button type="button" data-range="month">This month</button>
            <button type="button" data-range="last">Last month</button>
        </div>
    </div>
    <div class="daterow">
        <label>From<input type="date" data-filter="from"></label>
        <label>To<input type="date" data-filter="to"></label>
        <button type="button" class="light" data-range="all">Clear</button>
    </div>
    <div class="filtersum">
        <div><small>Invoices</small><b data-sum="count">0</b></div>
        <div><small>Dollars</small><b data-sum="usd">—</b></div>
        <div><small>Total</small><b data-sum="total">—</b></div>
        <div class="good"><small>Paid</small><b data-sum="paid">—</b></div>
        <div class="bad"><small>Due</small><b data-sum="due">—</b></div>
    </div>
</section>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const box = document.querySelector('.billfilter'), rows = [...document.querySelectorAll('.billrow[data-date]')];
    const field = name => box.querySelector(`[data-filter=${name}]`);
    const money = n => box.dataset.sign + (n / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + box.dataset.unit;
    let status = box.dataset.default, filtering = false;
    const setStatus = value => {
        status = value;
        box.querySelectorAll('[data-status-is]').forEach(b => b.classList.toggle('on', b.dataset.statusIs === value));
    };
    const apply = () => {
        const from = field('from').value, to = field('to').value, text = field('text').value.trim().toLowerCase();
        const active = Boolean(from || to || text || status !== box.dataset.default), sum = { count: 0, usd: 0, total: 0, paid: 0, due: 0 };
        rows.forEach(row => {
            const d = row.dataset;
            const show = (!from || d.date >= from) && (!to || d.date <= to)
                && (!status || (status === 'new' ? d.status !== 'paid' && !d.billed : status === 'open' ? d.status !== 'paid' : d.status === status))
                && (!text || d.text.toLowerCase().includes(text));
            row.hidden = !show;
            if (show) { sum.count++; sum.usd += +d.usd; sum.total += +d.total; sum.paid += +d.paid; sum.due += +d.due; }
            // What is searched for is what gets billed or paid: tick exactly the rows on screen.
            const tick = row.querySelector('.billtick');
            if (tick && (active || filtering)) tick.checked = active && show;
        });
        filtering = active;
        box.querySelector('[data-sum=count]').textContent = sum.count;
        box.querySelector('[data-sum=usd]').textContent = '$' + (sum.usd / 100).toLocaleString('en-US', { minimumFractionDigits: 2 });
        ['total', 'paid', 'due'].forEach(k => box.querySelector(`[data-sum=${k}]`).textContent = money(sum[k]));
        document.dispatchEvent(new CustomEvent('bills-filtered', { detail: { nothing: active && !sum.count } }));
    };
    const day = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    box.querySelectorAll('[data-status-is]').forEach(button => button.addEventListener('click', () => { setStatus(button.dataset.statusIs); apply(); }));
    box.querySelectorAll('[data-range]').forEach(button => button.addEventListener('click', () => {
        const range = button.dataset.range, now = new Date();
        let start = new Date(now), end = new Date(now);
        if (range === 'week') start.setDate(now.getDate() - 6);
        if (range === 'month') start.setDate(1);
        if (range === 'last') { start = new Date(now.getFullYear(), now.getMonth() - 1, 1); end = new Date(now.getFullYear(), now.getMonth(), 0); }
        const all = range === 'all';
        field('from').value = all ? '' : day(start);
        field('to').value = all ? '' : day(end);
        if (all) field('text').value = '';
        // A period shows everything in it, paid and due; Clear goes back to the usual view.
        setStatus(all ? box.dataset.default : '');
        box.querySelectorAll('[data-range]').forEach(b => b.classList.toggle('on', b === button && !all));
        apply();
    }));
    ['from', 'to'].forEach(name => field(name).addEventListener('change', () => { if (field(name).value) setStatus(''); apply(); }));
    field('text').addEventListener('input', apply);
    apply();
});
</script>
