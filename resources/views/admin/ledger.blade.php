@extends('layouts.app')
@section('title', $user->name)
@section('content')
<div class="head">
    <div><h1>{{ $user->name }}</h1>{{ ucfirst(\App\Models\User::roleWord($user->role)) }} · {{ $user->hasLogin() ? $user->email : 'No login' }}</div>
    <div>
        @if (auth()->user()->allows('payments'))<a class="btn" href="{{ route('admin.payments.create', $user) }}">{{ $user->role === 'vendor' ? 'Payment Send' : 'Payment In' }}</a>@endif
        @if (auth()->user()->isOwner())<button type="button" class="light" data-open="userEdit">Edit details</button>@endif
        @if ($user->hasLogin())
        <form class="inline" method="post" action="{{ route('admin.users.resend', $user) }}" onsubmit="return confirm('Set a new temporary password and email it?')">
            @csrf<button class="light">Send new password</button>
        </form>
        @endif
        <form class="inline" method="post" action="{{ route('admin.users.toggle', $user) }}">
            @csrf<button class="{{ $user->active ? 'danger' : 'light' }}">{{ $user->active ? 'Disable' : 'Enable' }}</button>
        </form>
    </div>
</div>
@if (auth()->user()->isOwner())
<dialog id="userEdit" class="small-popup" @if ($errors->details->any()) data-show @endif>
    <div class="dhead"><div><h2>Edit {{ $user->role === 'vendor' ? 'supplier' : 'client' }}</h2><p>If you change the email, the old password stops working and new login details go to the new address.</p></div><button class="x" type="button" data-close>✕</button></div>
    <form method="post" action="{{ route('admin.users.details', $user) }}">
        @csrf @method('put')
        @php $bad = $errors->details->any(); @endphp
        @if ($bad)<p class="info">{{ $errors->details->first() }}</p>@endif
        <label>Name<input name="name" value="{{ $bad ? old('name') : $user->name }}" required></label>
        <label>Email<input type="email" name="email" value="{{ $bad ? old('email') : ($user->hasLogin() ? $user->email : '') }}" @required($user->role === 'client' || $user->hasLogin())></label>
        <div class="pair">
            <label>Phone<input name="phone" value="{{ $bad ? old('phone') : $user->phone }}"></label>
            <label>Company<input name="company" value="{{ $bad ? old('company') : $user->company }}"></label>
        </div>
        <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button>Save</button></div>
    </form>
</dialog>
@endif
@include('partials.totals')

@if ($user->role === 'vendor' && auth()->user()->isOwner())
<section class="card billlink">
    <div>
        <b>USDT rate by supplier: {{ $user->can_rate ? 'Allowed' : 'Not allowed' }}</b>
        <p class="muted">{{ $user->can_rate ? $user->name . ' can fill in the rate of a top-up that has none. A saved rate can only be changed by you.' : 'Only your side sets the rate. Allow it if ' . $user->name . ' should fill it in.' }}@unless ($user->hasLogin()) This supplier has no login yet.@endunless</p>
    </div>
    <form method="post" action="{{ route('admin.users.rate', $user) }}">@csrf<button class="{{ $user->can_rate ? 'danger' : '' }}">{{ $user->can_rate ? 'Remove permission' : 'Allow' }}</button></form>
</section>
@endif

<section class="card billlink" id="billlink">
    <div>
        <b>Bill link (opens without login)</b>
        <p class="muted">Anyone who has this link can see {{ $user->name }}'s {{ $user->role === 'vendor' ? 'statement' : 'bill' }}. @if (! $user->active) The account is disabled, so the link is closed. @endif</p>
    </div>
    @if ($user->bill_token)
        <div class="linkrow">
            <input id="billUrl" readonly value="{{ route('bill.link', $user->bill_token) }}" onfocus="this.select()">
            <button type="button" id="copyBill">Copy link</button>
            <a class="btn outline" href="{{ route('bill.link', $user->bill_token) }}" target="_blank" rel="noopener">View</a>
        </div>
        <div class="linkrow">
            <form method="post" action="{{ route('admin.users.link', $user) }}" onsubmit="return confirm('Make a new link? The old one will stop working.')">@csrf<button class="light">New link</button></form>
            <form method="post" action="{{ route('admin.users.link.off', $user) }}" onsubmit="return confirm('Turn this link off?')">@csrf @method('delete')<button class="danger">Turn off</button></form>
        </div>
        <script>
        document.getElementById('copyBill').addEventListener('click', async event => {
            const input = document.getElementById('billUrl');
            input.select();
            try { await navigator.clipboard.writeText(input.value); } catch (e) { document.execCommand('copy'); }
            event.target.textContent = 'Copied';
        });
        </script>
    @else
        <form method="post" action="{{ route('admin.users.link', $user) }}">@csrf<button>Create bill link</button></form>
    @endif
</section>

@if ($bills->count() || $made->count())
    @error('bill')<p class="info">{{ $message }}</p>@enderror
    @include('partials.bills', ['button' => '', 'currency' => $user->currency(), 'makeBill' => route('admin.users.bills.store', $user)])
    @if ($made->count())
        @php $all = \App\Support\Billing::bills($user); @endphp
        <section class="card billlink" id="bills-made" data-short>
            <div><b>Bills made</b><p class="muted">Each link opens without login and updates as payments come in.</p></div>
            @foreach ($made as $item)
                @php $sum = $item->summary($all); @endphp
                <div class="made">
                    <p><b>{{ $item->number() }}</b> · {{ $item->created_at->timezone('Asia/Dhaka')->format('d M Y') }} · {{ \App\Support\Money::usd((int) $sum['new']->concat($sum['previous'])->sum(fn ($r) => $r['entry']->dollar_cents)) }} · Total {{ \App\Support\Money::in($user->currency(), $sum['total']) }} · Paid {{ \App\Support\Money::in($user->currency(), $sum['paid']) }} ({{ $sum['total'] > 0 ? (int) floor($sum['paid'] * 100 / $sum['total']) : 0 }}%) · <b>Due {{ \App\Support\Money::in($user->currency(), $sum['due']) }}</b></p>
                    <div class="linkrow">
                        <input readonly value="{{ route('bill.made', $item->token) }}" onfocus="this.select()">
                        <button type="button" data-copy>Copy link</button>
                        <a class="btn outline" href="{{ route('bill.made', $item->token) }}" target="_blank" rel="noopener">View</a>
                        @if ($user->role === 'client' && $user->hasLogin())<form method="post" action="{{ route('admin.users.bills.mail', [$user, $item]) }}">@csrf<button class="light">Email invoice</button></form>@endif
                        <form method="post" action="{{ route('admin.users.bills.destroy', [$user, $item]) }}" onsubmit="return confirm('Delete this bill? Its link will stop working.')">@csrf @method('delete')<button class="danger">Delete</button></form>
                    </div>
                </div>
            @endforeach
        </section>
        <script>
        document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => {
            const input = button.previousElementSibling;
            input.select();
            try { await navigator.clipboard.writeText(input.value); } catch (e) { document.execCommand('copy'); }
            button.textContent = 'Copied';
        }));
        </script>
    @endif
    {{-- Holds the ticked invoices for "Make bill link". --}}
    <form id="payForm" method="post" action="{{ route('admin.users.bills.store', $user) }}">@csrf</form>
@endif

@include('partials.statement', ['viewer' => $user->role, 'account' => $user, 'canDelete' => true])
@endsection
