@php
    use App\Support\Money;
    // old() belongs to whichever popup was submitted.
    $v = fn (string $name, $default) => old('_popup') === $fid ? old($name, $default) : $default;
@endphp
<form method="post" autocomplete="off" enctype="multipart/form-data" class="fund"
      action="{{ $entry->exists ? route('admin.entries.update', $entry) : route('admin.entries.store') }}">
    @csrf
    @if ($entry->exists) @method('put') @endif
    <input type="hidden" name="_popup" value="{{ $fid }}">

    <h3>Ad account</h3>
    <label>Ad account
        <input class="search" list="accountList" placeholder="Type the account name, the ad account ID, the BM or the client">
    </label>
    <p class="hint">The list comes from the ad accounts you have added funds to before.</p>
    <div class="info empty">Pick the ad account; its ID, BM and BM ID fill in by themselves.</div>
    <div class="chips account" hidden></div>
    <p><button type="button" class="linkbtn newaccount">+ Add a new ad account</button></p>
    <div class="pair manual" hidden>
        <label>Ad account name<input name="ad_account_name" value="{{ $v('ad_account_name', $entry->ad_account_name) }}" required></label>
        <label>Ad account ID<input name="ad_account_id" value="{{ $v('ad_account_id', $entry->ad_account_id) }}" required></label>
        <label>Business Manager<input name="bm_name" value="{{ $v('bm_name', $entry->bm_name) }}"></label>
        <label>BM ID<input name="bm_id" value="{{ $v('bm_id', $entry->bm_id) }}"></label>
        <label>Client
            <select name="client_id" required>
                <option value="">Choose the client</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" data-code="{{ $client->code() }}" data-name="{{ $client->name }}" @selected($v('client_id', $entry->client_id) == $client->id)>{{ $client->name }} ({{ $client->code() }})</option>
                @endforeach
            </select>
        </label>
    </div>

    <h3 class="rule">Card and money</h3>
    <div class="pair">
        <div>
            <label>Card used (full number)
                <input name="card_number" class="cardnumber" list="cardList" inputmode="numeric" placeholder="e.g. 5312 6801 2234 4471" value="{{ $entry->card_number ? $entry->fullCard() : '' }}" required>
            </label>
            <p class="hint">The card the vendor gave. Search it later by the full number or the last 4.</p>
        </div>
        <div>
            <label>Vendor
                <select name="vendor_id" class="vendor" required>
                    <option value="">Choose the vendor</option>
                    @foreach ($vendors as $vendor)
                        <option value="{{ $vendor->id }}" @selected($v('vendor_id', $entry->vendor_id) == $vendor->id)>{{ $vendor->name }}</option>
                    @endforeach
                </select>
            </label>
            <p class="hint">Not in the list? Add a vendor with the button below.</p>
        </div>
    </div>
    <div class="chips cardinfo" hidden></div>
    <p><button type="button" class="linkbtn" data-open="vendorPopup">+ Add a new vendor</button></p>
    <div class="pair">
        <label>Dollars added<input name="dollars" inputmode="decimal" value="{{ $v('dollars', Money::plain($entry->dollar_cents)) }}" required></label>
        <div>
            <label>Rate (৳ per $) <em>(optional)</em><input name="buy_rate" inputmode="decimal" placeholder="Add it later if you do not know it yet" value="{{ $v('buy_rate', Money::plain($entry->buy_rate)) }}"></label>
            <p class="hint">Top-ups without a rate are listed so you can add it later.</p>
        </div>
    </div>
    <div class="info calc" hidden></div>
    <div class="pair">
        <label>Selling rate to the client (৳ per $)<input name="sell_rate" inputmode="decimal" value="{{ $v('sell_rate', Money::plain($entry->sell_rate)) }}" required></label>
        <span></span>
        <label>Date<input type="date" name="entry_date" value="{{ $v('entry_date', $entry->entry_date?->format('Y-m-d')) }}" required></label>
        <label>Status
            <select name="status">
                @foreach (\App\Models\Entry::STATUSES as $status)
                    <option value="{{ $status }}" @selected($v('status', $entry->status) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
        <label>Transaction or reference ID<input name="txn_id" placeholder="From Meta billing or the vendor" value="{{ $v('txn_id', $entry->txn_id) }}"></label>
        <div>
            <label>Screenshot or receipt <em>(optional)</em><input type="file" name="receipt" accept=".jpg,.jpeg,.png,.pdf"></label>
            <p class="hint">Photo or PDF, up to 8 MB.</p>
        </div>
    </div>
    <label>Note <em>(optional)</em><textarea name="note" rows="2" placeholder="Anything useful, e.g. paid in two parts">{{ $v('note', $entry->note) }}</textarea></label>
    <div class="actions">
        <button class="outline" type="button" data-close>Cancel</button>
        <button>{{ $entry->exists ? 'Save' : 'Save top-up' }}</button>
    </div>
</form>
