{{-- App-style bottom bar, shown on phones only. --}}
@if (! $me->must_change_password)
    @php
        $user = 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0';
        if ($me->isAdmin()) {
            $items = [
                ['Home', route('admin.dashboard'), $home, request()->routeIs('admin.dashboard'), ''],
                ['Funds', route('admin.entries.index'), $sales, request()->routeIs('admin.entries.*'), ''],
                ['New sale', route('admin.entries.create'), $plus, false, 'add'],
                ['Payments', route('admin.payments.index'), $box, request()->routeIs('admin.payments.*'), ''],
                ['Profile', route('profile.edit'), $user, request()->routeIs('profile.*'), ''],
            ];
        } elseif ($me->role === 'client') {
            $on = request()->routeIs('portal');
            $items = [
                ['Bills', route('portal') . '#bills', $home, $on, 'bills'],
                ['History', route('portal') . '#funds', $sales, false, 'funds'],
                ['Request', route('portal', ['request' => 1]), $plus, false, 'add'],
                ['Payments', route('portal') . '#payments', $box, false, 'payments'],
                ['Profile', route('profile.edit'), $user, request()->routeIs('profile.*'), ''],
            ];
        } else {
            $items = [
                ['Home', route('portal'), $home, request()->routeIs('portal'), ''],
                ['Profile', route('profile.edit'), $user, request()->routeIs('profile.*'), ''],
            ];
        }
    @endphp
    <nav class="tabbar" aria-label="Main">
        @foreach ($items as [$label, $url, $icon, $on, $kind])
            <a href="{{ $url }}" class="{{ $on ? 'on' : '' }} {{ $kind === 'add' ? 'fab' : '' }}" @if ($kind === 'add' && $me->role === 'client') data-request @elseif ($kind) data-tabnav="{{ $kind }}" @endif>
                <i><svg viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg></i><span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>
@endif
