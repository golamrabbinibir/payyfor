@php use App\Support\Money; @endphp
<nav class="tabs ptabs">
    <a href="#bills" data-tab="bills">Bills</a>
    <a href="#funds" data-tab="funds">Transactions</a>
</nav>

<section data-panel="bills">
    @include('partials.bills', ['button' => 'Pay now'])
</section>

<section data-panel="funds">
    @include('portal.feed')
    @include('partials.statement', ['account' => $me, 'viewer' => 'client', 'canDelete' => false, 'showPayments' => false, 'showHistory' => false])
</section>

@include('portal.request-popup')

<dialog id="payBills" @if ($errors->any() && old('amount')) data-show @endif>
    <div class="dhead"><div><h2>Pay your bill</h2><p>Send the money to one of these accounts, then upload the screenshot.</p></div><button class="x" type="button" data-close>✕</button></div>
    @php $usable = $banks->where('active', true); @endphp
    @if ($usable->isEmpty())
        <p class="info">No bank account has been added yet. Please ask in the live chat.</p>
    @else
        <form id="payForm" method="post" action="{{ route('proofs.store') }}" enctype="multipart/form-data">
            @csrf
            <p class="caps">1. Choose where you paid</p>
            <div class="bankpick">
                @foreach ($usable as $bank)
                    <label>
                        <input type="radio" name="bank_account_id" value="{{ $bank->id }}" required @checked(old('bank_account_id') == $bank->id || $usable->count() === 1)>
                        <span><b>{{ $bank->bank_name }}</b><em class="mono">{{ $bank->account_number }}</em><small>{{ $bank->account_name }}@if ($bank->branch) · {{ $bank->branch }} @endif</small>@if ($bank->note)<small>{{ $bank->note }}</small>@endif</span>
                    </label>
                @endforeach
            </div>
            <p class="caps">2. Tell us what you sent</p>
            <div class="pair">
                <label>Amount (৳)<input name="amount" inputmode="decimal" value="{{ old('amount') }}" required></label>
                <label>Transaction ID <em>(optional)</em><input name="txn_ref" maxlength="80" value="{{ old('txn_ref') }}"></label>
            </div>
            <label>Payment screenshot<input type="file" name="screenshot" accept=".jpg,.jpeg,.png,.pdf" required></label>
            <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button class="accent">Submit for approval</button></div>
        </form>
    @endif
</dialog>
<script>
(() => {
    const tabs = [...document.querySelectorAll('[data-tab]')];
    const open = name => {
        if (['payments', 'requests'].includes(name)) name = 'funds';
        if (!tabs.some(t => t.dataset.tab === name)) name = 'bills';
        tabs.forEach(t => t.classList.toggle('on', t.dataset.tab === name));
        document.querySelectorAll('[data-panel]').forEach(p => p.hidden = p.dataset.panel !== name);
        document.querySelectorAll('[data-tabnav]').forEach(a => a.classList.toggle('on', a.dataset.tabnav === name));
    };
    tabs.forEach(t => t.addEventListener('click', event => { event.preventDefault(); history.replaceState(null, '', '#' + t.dataset.tab); open(t.dataset.tab); }));
    // Menu links on this page only change the part after #.
    window.addEventListener('hashchange', () => { open(location.hash.slice(1)); document.body.classList.remove('nav-open'); });
    // "Request funds" in the menu opens the popup without reloading.
    document.querySelectorAll('[data-request]').forEach(a => a.addEventListener('click', event => {
        event.preventDefault();
        document.body.classList.remove('nav-open');
        document.getElementById('requestPopup').showModal();
    }));
    open(location.hash.slice(1) || 'bills');
})();
</script>
