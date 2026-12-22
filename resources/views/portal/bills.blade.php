<h1>Bills</h1>
@include('partials.bills', ['button' => 'Pay now'])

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
