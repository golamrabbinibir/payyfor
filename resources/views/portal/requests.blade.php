@php
    use App\Support\Money;
    $isNew = $accounts->isEmpty() || old('account') === 'new';
@endphp
<div class="card list">
    <h2>My fund requests <button type="button" class="accent small" data-open="requestPopup">+ Request funds</button></h2>
    <div class="table"><table>
        <thead><tr><th>Asked</th><th>Ad account</th><th class="num">Dollars</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($requests as $item)
            <tr>
                <td data-label="Asked">{{ $item->created_at->timezone('Asia/Dhaka')->format('d M, g:i A') }}</td>
                <td data-label="Ad account">{{ $item->ad_account_name }}<small class="mono">{{ $item->ad_account_id }}</small></td>
                <td data-label="Dollars" class="num"><b>{{ Money::usd($item->dollar_cents) }}</b></td>
                <td data-label="Status"><span class="badge {{ ['pending' => 'pending', 'done' => 'done', 'rejected' => 'off'][$item->status] }}">{{ ['pending' => 'waiting', 'done' => 'added', 'rejected' => 'rejected'][$item->status] }}</span>@if ($item->reason)<small>{{ $item->reason }}</small>@endif</td>
            </tr>
        @empty
            <tr><td colspan="4">No requests yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<dialog id="requestPopup" class="small-popup" @if ($errors->any() && old('account')) data-show @endif>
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
