{{-- The bill list with tick boxes. The boxes belong to the form id="payForm" in the popup of the page. --}}
@php
    use App\Support\Money;
    $open = $bills->where('due', '>', 0);
    $ticked = array_map('intval', (array) old('entry_ids', []));
@endphp
<div class="card list">
    <h2>Bills <span class="muted">{{ $open->count() }} unpaid · {{ $bills->count() - $open->count() }} paid</span></h2>
    <div class="table"><table>
        <thead><tr><th>Select</th><th>Invoice</th><th>Ad account</th><th class="num">Dollars</th><th class="num">Bill</th><th class="num">Paid</th><th class="num">Due</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($bills->sortByDesc(fn ($b) => [$b['due'] > 0, $b['entry']->entry_date, $b['entry']->id]) as $bill)
            @php $entry = $bill['entry']; @endphp
            <tr>
                <td>@if ($bill['due'] > 0)<input type="checkbox" form="payForm" name="entry_ids[]" value="{{ $entry->id }}" class="billtick" data-due="{{ $bill['due'] }}" @checked(in_array($entry->id, $ticked, true)) aria-label="Select invoice {{ $entry->reference }}">@else ✓ @endif</td>
                <td><b class="mono">{{ $entry->reference }}</b><small>{{ $entry->entry_date->format('d M Y') }}@if (in_array($entry->id, $checking, true)) · payment being checked @endif</small></td>
                <td>{{ $entry->ad_account_name }}<small class="mono">{{ $entry->ad_account_id }}</small></td>
                <td class="num">{{ Money::usd($entry->dollar_cents) }}<small>@ ৳{{ Money::plain($entry->sell_rate) }}</small></td>
                <td class="num">{{ Money::taka($bill['total']) }}</td>
                <td class="num good">{{ Money::taka($bill['paid']) }}</td>
                <td class="num">{{ Money::taka($bill['due']) }}</td>
                <td><span class="badge {{ ['paid' => 'done', 'partial' => 'pending', 'due' => 'off'][$bill['status']] }}">{{ $bill['status'] }}</span></td>
            </tr>
        @empty
            <tr><td colspan="8">No bills yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if ($open->count())
        <div class="paybar">
            <div><small class="picked">All unpaid bills</small><b class="pickedsum" data-all="{{ $open->sum('due') }}">{{ Money::taka($open->sum('due')) }}</b></div>
            <button type="button" class="accent" data-open="payBills" data-fill>{{ $button }}</button>
        </div>
    @endif
</div>
<script>
(() => {
    const ticks = [...document.querySelectorAll('.billtick')], sum = document.querySelector('.pickedsum');
    if (!sum) return;
    const chosen = () => ticks.filter(t => t.checked);
    const total = () => chosen().length ? chosen().reduce((all, t) => all + Number(t.dataset.due), 0) : Number(sum.dataset.all);
    const show = () => {
        sum.textContent = '৳' + (total() / 100).toLocaleString('en-US', { minimumFractionDigits: 2 });
        document.querySelector('.picked').textContent = chosen().length ? `${chosen().length} bill(s) selected` : 'All unpaid bills';
    };
    ticks.forEach(t => t.addEventListener('change', show));
    document.querySelector('[data-fill]').addEventListener('click', () => document.querySelector('#payForm [name=amount]').value = (total() / 100).toFixed(2));
    show();
})();
</script>
