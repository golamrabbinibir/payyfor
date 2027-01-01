@php use App\Support\Money; @endphp
<div class="feed" data-short>
    @forelse ($items as $item)
        <article class="card tx">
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
        <div class="card">{{ $empty }}</div>
    @endforelse
</div>
