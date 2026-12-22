@php $isNew = $accounts->isEmpty() || old('account') === 'new'; @endphp
<dialog id="requestPopup" class="small-popup" @if (request('request') || ($errors->any() && old('account'))) data-show @endif>
    <div class="dhead"><div><h2>Request funds</h2><p>Which ad account, and how many dollars?</p></div><button class="x" type="button" data-close>✕</button></div>
    <form method="post" action="{{ route('requests.store') }}">
        @csrf
        <label>Ad account
            <select name="account" id="requestAccount">
                @foreach ($accounts as $id => $name)
                    <option value="{{ $id }}" @selected(old('account') === (string) $id)>{{ $name }} ({{ $id }})</option>
                @endforeach
                <option value="new" @selected($isNew)>Another ad account</option>
            </select>
        </label>
        <div class="pair" id="newAccount" @if (! $isNew) hidden @endif>
            <label>Ad account ID<input name="ad_account_id" maxlength="40" value="{{ old('ad_account_id') }}"></label>
            <label>Ad account name<input name="ad_account_name" maxlength="190" value="{{ old('ad_account_name') }}"></label>
        </div>
        <label>Dollars needed<input name="dollars" inputmode="decimal" placeholder="e.g. 200" value="{{ old('dollars') }}" required></label>
        <label>Note <em>(optional)</em><textarea name="note" rows="2" maxlength="500">{{ old('note') }}</textarea></label>
        <div class="actions"><button class="outline" type="button" data-close>Cancel</button><button class="accent">Send request</button></div>
    </form>
</dialog>
<script>
document.getElementById('requestAccount').addEventListener('change', event => document.getElementById('newAccount').hidden = event.target.value !== 'new');
</script>
<script>
document.querySelectorAll('[data-request]').forEach(a => a.addEventListener('click', event => {
    event.preventDefault();
    document.body.classList.remove('nav-open');
    document.getElementById('requestPopup').showModal();
}));
</script>
