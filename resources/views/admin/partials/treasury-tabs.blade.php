@if (auth()->user()->allows('treasury') && auth()->user()->allows('report'))
<div class="tabs sections">
    <a href="{{ route('admin.treasury') }}" class="{{ request()->routeIs('admin.treasury*') ? 'on' : '' }}">Treasury</a>
    <a href="{{ route('admin.report') }}" class="{{ request()->routeIs('admin.report*') ? 'on' : '' }}">Profit &amp; report</a>
</div>
@endif
