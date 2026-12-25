{{-- Narrows the rows carrying data-date on this page and adds up what is shown. Amounts are poisha or USDT cents. --}}
@php $usdt = ($currency ?? 'BDT') === 'USDT'; @endphp
<section class="card billfilter" data-sign="{{ $usdt ? '' : '৳' }}" data-unit="{{ $usdt ? ' USDT' : '' }}">
    <div class="filterrow">
        <label>From<input type="date" data-filter="from"></label>
        <label>To<input type="date" data-filter="to"></label>
        <label>Status<select data-filter="status">
            <option value="">All</option>
            <option value="open">Unpaid + part paid</option>
            <option value="due">Unpaid</option>
            <option value="partial">Part paid</option>
            <option value="paid">Paid</option>
        </select></label>
        <label>Search<input type="search" data-filter="text" placeholder="Name, card or ID"></label>
    </div>
    <div class="filterchips">
        <button type="button" class="light" data-range="today">Today</button>
        <button type="button" class="light" data-range="week">Last 7 days</button>
        <button type="button" class="light" data-range="month">This month</button>
        <button type="button" class="light" data-range="all">Clear</button>
    </div>
    <div class="filtersum">
        <div><small>Bills shown</small><b data-sum="count">0</b></div>
        <div><small>Total</small><b data-sum="total">—</b></div>
        <div><small>Paid</small><b data-sum="paid">—</b></div>
        <div><small>Due</small><b data-sum="due">—</b></div>
    </div>
</section>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const box = document.querySelector('.billfilter'), rows = [...document.querySelectorAll('.billrow[data-date]')];
    const field = name => box.querySelector(`[data-filter=${name}]`);
    const money = n => box.dataset.sign + (n / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + box.dataset.unit;
    let filtering = false;
    const apply = () => {
        const from = field('from').value, to = field('to').value, status = field('status').value, text = field('text').value.trim().toLowerCase();
        const active = Boolean(from || to || status || text), sum = { count: 0, total: 0, paid: 0, due: 0 };
        rows.forEach(row => {
            const d = row.dataset;
            const show = (!from || d.date >= from) && (!to || d.date <= to)
                && (!status || (status === 'open' ? d.status !== 'paid' : d.status === status))
                && (!text || d.text.toLowerCase().includes(text));
            row.hidden = !show;
            if (show) { sum.count++; sum.total += +d.total; sum.paid += +d.paid; sum.due += +d.due; }
            // What is filtered is what gets billed or paid: tick exactly the unpaid rows on screen.
            const tick = row.querySelector('.billtick');
            if (tick && (active || filtering)) { tick.checked = active && show; tick.dispatchEvent(new Event('change')); }
        });
        filtering = active;
        box.querySelector('[data-sum=count]').textContent = sum.count;
        ['total', 'paid', 'due'].forEach(k => box.querySelector(`[data-sum=${k}]`).textContent = money(sum[k]));
        // With a filter showing nothing unpaid, the buttons must not fall back to every bill.
        const none = active && !rows.some(r => !r.hidden && r.dataset.status !== 'paid');
        document.querySelectorAll('.paybar button').forEach(b => b.disabled = none);
    };
    const day = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    box.querySelectorAll('[data-range]').forEach(button => button.addEventListener('click', () => {
        const now = new Date(), start = new Date();
        if (button.dataset.range === 'week') start.setDate(now.getDate() - 6);
        if (button.dataset.range === 'month') start.setDate(1);
        const all = button.dataset.range === 'all';
        field('from').value = all ? '' : day(start);
        field('to').value = all ? '' : day(now);
        if (all) { field('status').value = ''; field('text').value = ''; }
        apply();
    }));
    box.addEventListener('input', apply);
    box.addEventListener('change', apply);
    apply();
});
</script>
