@php use App\Support\Money; @endphp
<div class="feedhead">
    <div>
        <h2>Transactions</h2>
        <p class="muted">Top-ups, payments and requests, with your due before and after.</p>
        <p class="total">Total added <b>{{ Money::usd($totals['dollars']) }}</b></p>
    </div>
    <button type="button" class="accent" data-open="requestPopup">+ Add funds</button>
</div>
<nav class="tabs chipsbar">
    @foreach (['' => 'All', 'topup' => 'Top-ups', 'payment' => 'Payments', 'request' => 'Requests'] as $kind => $name)
        <a href="#funds" data-kind="{{ $kind }}" class="{{ $kind === '' ? 'on' : '' }}">{{ $name }}</a>
    @endforeach
</nav>
<div class="feed">
    @forelse ($feed as $item)
        <article class="card tx" data-type="{{ $item['kind'] }}">
            <div class="txmain">
                <span class="tag {{ $item['kind'] }}">{{ $item['label'] }}</span>
                <b>{{ $item['title'] }}</b>
                @if ($item['detail'])<small class="mono">{{ $item['detail'] }}</small>@endif
                <small>{{ $item['at']->format('d M Y, g:i A') }}</small>
                @isset($item['before'])
                    <small class="move">Due {{ Money::taka($item['before']) }} → <strong>{{ Money::taka($item['after']) }}</strong></small>
                @endisset
            </div>
            <div class="txside">
                <b class="{{ $item['kind'] === 'payment' ? 'good' : '' }}">{{ $item['amount'] }}</b>
                @if ($item['sub'])<small>{{ $item['sub'] }}</small>@endif
                <span class="badge {{ $item['badge'][0] }}">{{ $item['badge'][1] }}</span>
                @if ($item['url'])<a class="btn outline small" target="_blank" href="{{ $item['url'] }}">Invoice</a>@endif
                @isset($item['file'])<a class="btn outline small" target="_blank" href="{{ $item['file'] }}">Screenshot</a>@endisset
            </div>
        </article>
    @empty
        <div class="card">Nothing yet. Use “Add funds” to send your first request.</div>
    @endforelse
</div>
<script>
document.querySelectorAll('[data-kind]').forEach(chip => chip.addEventListener('click', event => {
    event.preventDefault();
    document.querySelectorAll('[data-kind]').forEach(c => c.classList.toggle('on', c === chip));
    document.querySelectorAll('.tx').forEach(row => row.hidden = chip.dataset.kind !== '' && row.dataset.type !== chip.dataset.kind);
}));
</script>
