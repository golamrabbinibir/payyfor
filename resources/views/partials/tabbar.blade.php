{{-- App-style bottom bar, shown on phones only. --}}
@if (! $me->must_change_password)
    @php
        if ($me->isAdmin()) {
            $items = [
                ['Home', route('admin.dashboard'), $home, request()->routeIs('admin.dashboard'), ''],
                ['Funds', route('admin.entries.index'), $sales, request()->routeIs('admin.entries.*'), ''],
                ['New sale', route('admin.entries.create'), $plus, false, 'add'],
                ['Payments', route('admin.payments.index'), $box, request()->routeIs('admin.payments.*'), ''],
                ['Requests', route('admin.requests.index'), 'M4 6h16M4 12h16M4 18h10', request()->routeIs('admin.requests.*'), ''],
            ];
            $needs = ['dashboard', 'entries', 'entries', 'payments', 'requests'];
            $items = array_values(array_filter($items, fn ($i) => $me->allows($needs[$i]), ARRAY_FILTER_USE_KEY));
        } elseif ($me->role === 'client') {
            $items = [
                ['Home', route('portal'), $home, request()->routeIs('portal'), ''],
                ['Bills', route('portal.bills'), 'M7 3h10v18l-2.5-2-2.5 2-2.5-2L7 21zM10 8h4M10 12h4', request()->routeIs('portal.bills'), ''],
                ['Request', route('portal', ['request' => 1]), $plus, false, 'add'],
                ['History', route('portal.funds'), $sales, request()->routeIs('portal.funds'), ''],
                ['Payments', route('portal.payments'), $box, request()->routeIs('portal.payments'), ''],
            ];
        } else {
            $items = [
                ['Home', route('portal'), 'M3 11l9-8 9 8M5 10v10h14V10', request()->routeIs('portal'), ''],
                ['Bills', route('portal.bills'), 'M7 3h10v18l-2.5-2-2.5 2-2.5-2L7 21zM10 8h4M10 12h4', request()->routeIs('portal.bills'), ''],
                ['Top-ups', route('portal.funds'), 'M12 3v18M16 7H10a2.5 2.5 0 000 5h4a2.5 2.5 0 010 5H7', request()->routeIs('portal.funds'), ''],
                ['Payments', route('portal.payments'), 'M3 7h18v11H3zM3 11h18', request()->routeIs('portal.payments'), ''],
            ];
        }
    @endphp
    @if ($items)
    <nav class="tabbar" aria-label="Main">
        @foreach ($items as [$label, $url, $icon, $on, $kind])
            <a href="{{ $url }}" class="{{ $on ? 'on' : '' }} {{ $kind === 'add' ? 'fab' : '' }}" @if ($kind === 'add' && $me->role === 'client') data-request @endif>
                <i><svg viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg></i><span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>
    @endif
@endif
