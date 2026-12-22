@php
    use App\Support\Money;
@endphp
<form method="post" autocomplete="off" enctype="multipart/form-data" class="fund"
      action="{{ $entry->exists ? route('admin.entries.update', $entry) : route('admin.entries.store') }}">
    @csrf
    @if ($entry->exists) @method('put') @endif

    <h3>Ad account</h3>
    <label>Search a used ad account (fills the boxes below)
        <input id="accountSearch" list="accountList" placeholder="Type the account name or ID">
    </label>
    <datalist id="accountList">@foreach ($accounts->keys() as $key)<option value="{{ $key }}"></option>@endforeach</datalist>
    <div class="pair">
        <label>Ad account name<input name="ad_account_name" value="{{ old('ad_account_name', $entry->ad_account_name) }}" required></label>
        <label>Ad account ID<input name="ad_account_id" value="{{ old('ad_account_id', $entry->ad_account_id) }}" required></label>
        <label>Business Manager<input name="bm_name" value="{{ old('bm_name', $entry->bm_name) }}"></label>
        <label>BM ID<input name="bm_id" value="{{ old('bm_id', $entry->bm_id) }}"></label>
        <label>Client
            <select name="client_id" required>
                <option value="">Choose the client</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('client_id', $entry->client_id) == $client->id)>{{ $client->name }} ({{ $client->code() }})</option>
                @endforeach
            </select>
        </label>
    </div>

    <h3>Card and money</h3>
    <div class="pair">
        <label>Card used (full number)
            <input name="card_number" id="cardNumber" list="cardList" inputmode="numeric" value="{{ $entry->exists ? $entry->fullCard() : '' }}" required>
        </label>
        <label>Vendor
            <select name="vendor_id" id="vendorSelect" required>
                <option value="">Choose the vendor</option>
                @foreach ($vendors as $vendor)
                    <option value="{{ $vendor->id }}" @selected(old('vendor_id', $entry->vendor_id) == $vendor->id)>{{ $vendor->name }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <datalist id="cardList">@foreach ($usedCards->keys() as $number)<option value="{{ $number }}"></option>@endforeach</datalist>
    <div class="chips" id="cardChips" hidden></div>
    <p><a href="{{ route('admin.users.index', 'vendor') }}">+ Add a new vendor</a></p>
    <div class="pair">
        <label>Dollars added<input name="dollars" inputmode="decimal" value="{{ old('dollars', Money::plain($entry->dollar_cents)) }}" required></label>
        <label>Buying rate, ৳ per $ (optional)<input name="buy_rate" inputmode="decimal" placeholder="Add it later" value="{{ old('buy_rate', Money::plain($entry->buy_rate)) }}"></label>
        <label>Selling rate, ৳ per $<input name="sell_rate" inputmode="decimal" value="{{ old('sell_rate', Money::plain($entry->sell_rate)) }}" required></label>
        <label>Date<input type="date" name="entry_date" value="{{ old('entry_date', $entry->entry_date?->format('Y-m-d')) }}" required></label>
        <label>Status
            <select name="status">
                @foreach (\App\Models\Entry::STATUSES as $status)
                    <option value="{{ $status }}" @selected(old('status', $entry->status) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
        <label>Transaction or reference ID (optional)<input name="txn_id" value="{{ old('txn_id', $entry->txn_id) }}"></label>
        <label>Screenshot or receipt (photo or PDF, up to 8 MB)<input type="file" name="receipt" accept=".jpg,.jpeg,.png,.pdf"></label>
    </div>
    <label>Note (optional)<textarea name="note" rows="2">{{ old('note', $entry->note) }}</textarea></label>
    <div class="actions">
        <a class="btn light" href="{{ route('admin.entries.index') }}">Cancel</a>
        <button>Save top-up</button>
    </div>
</form>
<script>
(() => {
    const accounts = @json($accounts), cards = @json($usedCards);
    const form = document.querySelector('form.fund'), search = form.querySelector('#accountSearch');
    const card = form.querySelector('#cardNumber'), chips = form.querySelector('#cardChips');
    search.addEventListener('input', () => {
        const found = accounts[search.value];
        if (found) Object.entries(found).forEach(([name, value]) => form.elements[name].value = value ?? '');
    });
    card.addEventListener('input', () => {
        const number = card.value.replace(/[\s-]/g, ''), used = cards[number];
        chips.hidden = number.length < 13;
        const type = number[0] === '4' ? 'Visa' : /^(5[1-5]|2[2-7])/.test(number) ? 'Mastercard' : /^3[47]/.test(number) ? 'Amex' : 'Card';
        chips.textContent = `${type} · last 4: ${number.slice(-4)} · ` + (used ? `used ${used.count} time(s), ${used.dollars}` : 'new card');
        const vendor = form.querySelector('#vendorSelect');
        if (used && !vendor.value) vendor.value = used.vendor;
    });
})();
</script>
