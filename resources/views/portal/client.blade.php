@php use App\Support\Money; @endphp
<nav class="tabs ptabs">
    <a href="#bills" data-tab="bills">Bills</a>
    <a href="#funds" data-tab="funds">Ad fund history</a>
    <a href="#payments" data-tab="payments">Payment history</a>
    <a href="#requests" data-tab="requests">Fund requests</a>
</nav>

<section data-panel="bills">
    @include('partials.bills', ['button' => 'Pay now'])
</section>

<section data-panel="funds">
    @include('partials.statement', ['account' => $me, 'viewer' => 'client', 'canDelete' => false, 'showPayments' => false])
</section>

<section data-panel="payments">
    <div class="card list">
        <h2>Payments I sent</h2>
        <div class="table"><table>
            <thead><tr><th>Sent</th><th>Paid into</th><th>Txn ID</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($proofs as $proof)
                <tr>
                    <td>{{ $proof->created_at->timezone('Asia/Dhaka')->format('d M, g:i A') }}</td>
                    <td>{{ $proof->bank->bank_name }}</td>
                    <td class="mono">{{ $proof->txn_ref ?: '—' }}</td>
                    <td class="num">{{ Money::taka($proof->amount) }}</td>
                    <td><span class="badge {{ ['pending' => 'pending', 'approved' => 'done', 'rejected' => 'off'][$proof->status] }}">{{ $proof->status === 'pending' ? 'waiting' : $proof->status }}</span>@if ($proof->reason)<small>{{ $proof->reason }}</small>@endif</td>
                    <td class="num"><a class="btn outline small" target="_blank" href="{{ route('proofs.file', $proof) }}">Screenshot</a></td>
                </tr>
            @empty
                <tr><td colspan="6">You have not sent a payment yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
    <div class="card list">
        <h2>Received by PayyFor</h2>
        <div class="table"><table>
            <thead><tr><th>Date</th><th>Method</th><th>Note</th><th class="num">Amount</th></tr></thead>
            <tbody>
            @forelse ($payments as $payment)
                <tr>
                    <td>{{ $payment->paid_on->format('d M Y') }}</td>
                    <td>{{ $banks->get($payment->bank_account_id)?->bank_name ?? $payment->method }}</td>
                    <td>{{ $payment->note ?: '—' }}</td>
                    <td class="num good"><b>{{ Money::taka($payment->amount) }}</b></td>
                </tr>
            @empty
                <tr><td colspan="4">No payments yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</section>

<section data-panel="requests">
    @include('portal.requests')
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
    // The pages of the fund history reload the page, so stay on that tab.
    open(location.hash.slice(1) || (location.search.includes('page=') ? 'funds' : 'bills'));
})();
</script>
