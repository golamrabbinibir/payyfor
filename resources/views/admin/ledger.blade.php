@extends('layouts.app')
@section('title', $user->name)
@section('content')
<div class="head">
    <div><h1>{{ $user->name }}</h1>{{ ucfirst(\App\Models\User::roleWord($user->role)) }} · {{ $user->hasLogin() ? $user->email : 'No login' }}</div>
    <div>
        @if (auth()->user()->allows('payments'))<button type="button" data-open="payPopup">+ Add payment</button>@endif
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

<dialog id="payPopup" class="small-popup" @if ($errors->any()) data-show @endif>
    <div class="dhead"><div><h2>Add payment</h2><p>{{ $user->role === 'vendor' ? 'Money you paid the supplier.' : 'Money the client paid you.' }}</p></div><button class="x" type="button" data-close>✕</button></div>
    <form method="post" action="{{ route('admin.payments.store', $user) }}">
        @csrf
        <div class="pair">
            <label>Date<input type="date" name="paid_on" value="{{ old('paid_on', now()->format('Y-m-d')) }}" required></label>
            <label>Amount ({{ $user->role === 'vendor' ? 'USDT' : '৳' }})<input name="amount" inputmode="decimal" value="{{ old('amount') }}" required></label>
        </div>
        <label>Method
            <select name="method">@foreach ($user->role === 'vendor' ? \App\Models\Payment::USDT_METHODS : \App\Models\Payment::METHODS as $method)<option>{{ $method }}</option>@endforeach</select>
        </label>
        @if ($user->role === 'client')
        <label>Which bank <em>(optional)</em><select name="bank_account_id"><option value="">—</option>@foreach ($banks as $bank)<option value="{{ $bank->id }}">{{ $bank->label() }}</option>@endforeach</select></label>
        @endif
        <label>Note<input name="note" value="{{ old('note') }}"></label>
        <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button>Save payment</button></div>
    </form>
</dialog>

@if ($bills->count() || $made->count())
    @error('bill')<p class="info">{{ $message }}</p>@enderror
    @include('partials.bills', ['button' => 'Mark paid', 'currency' => $user->currency(), 'makeBill' => route('admin.users.bills.store', $user)])
    @if ($made->count())
        @php $all = \App\Support\Billing::bills($user); @endphp
        <section class="card billlink" id="bills-made">
            <div><b>Bills made</b><p class="muted">Each link opens without login and updates as payments come in.</p></div>
            @foreach ($made as $item)
                @php $sum = $item->summary($all); @endphp
                <div>
                    <p><b>{{ $item->number() }}</b> · {{ $item->created_at->timezone('Asia/Dhaka')->format('d M Y') }} · Total {{ \App\Support\Money::in($user->currency(), $sum['total']) }} · Paid {{ \App\Support\Money::in($user->currency(), $sum['paid']) }} · <b>Due {{ \App\Support\Money::in($user->currency(), $sum['due']) }}</b></p>
                    <div class="linkrow">
                        <input readonly value="{{ route('bill.made', $item->token) }}" onfocus="this.select()">
                        <button type="button" data-copy>Copy link</button>
                        <a class="btn outline" href="{{ route('bill.made', $item->token) }}" target="_blank" rel="noopener">View</a>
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
    <dialog id="payBills" class="small-popup">
        <div class="dhead"><div><h2>Mark paid</h2><p>Ticked bills are paid first; with none ticked, the oldest ones.</p></div><button class="x" type="button" data-close>✕</button></div>
        <form id="payForm" method="post" action="{{ route('admin.payments.store', $user) }}">
            @csrf
            <div class="pair">
                <label>Date<input type="date" name="paid_on" value="{{ now()->format('Y-m-d') }}" required></label>
                <label>Amount ({{ $user->role === 'vendor' ? 'USDT' : '৳' }})<input name="amount" inputmode="decimal" required></label>
                <label>Method<select name="method">@foreach ($user->role === 'vendor' ? \App\Models\Payment::USDT_METHODS : \App\Models\Payment::METHODS as $method)<option>{{ $method }}</option>@endforeach</select></label>
                @if ($user->role === 'client')<label>Which bank<select name="bank_account_id"><option value="">No bank (cash)</option>@foreach ($banks as $bank)<option value="{{ $bank->id }}">{{ $bank->label() }}</option>@endforeach</select></label>@endif
            </div>
            <label>Note<input name="note" maxlength="255"></label>
            <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button class="accent">Mark paid</button></div>
        </form>
    </dialog>
@endif

@include('partials.statement', ['viewer' => $user->role, 'account' => $user, 'canDelete' => true])
@endsection
