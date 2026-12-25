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
    @if (! $entry->exists && $v('request_id', $requestId ?? ''))
        <input type="hidden" name="request_id" value="{{ $v('request_id', $requestId ?? '') }}">
        <div class="info">Filling a customer's fund request. It is marked “added” when you save.</div>
    @endif

    <h3>Ad account</h3>
    <label>Ad account name or ID
        <input name="account" class="search" list="accountList" maxlength="190" placeholder="Type the ad account name or ID" value="{{ $v('account', \App\Models\Entry::accountLabel($entry->ad_account_id, $entry->ad_account_name, $entry->client?->name)) }}" required>
    </label>
    <p class="hint">Type a new one, or pick an ad account you have added funds to before.</p>
    <label>Client (sold to)
        <select name="client_id" required>
            <option value="">Choose the client</option>
            @foreach ($clients as $client)
                <option value="{{ $client->id }}" data-name="{{ $client->name }}" @selected($v('client_id', $entry->client_id) == $client->id)>{{ $client->name }} ({{ $client->code() }})</option>
            @endforeach
        </select>
    </label>
    <div class="info empty">Type the ad account; the client and the total added show here.</div>
    <div class="chips account" hidden></div>

    <h3 class="rule">Card and money</h3>
    <div class="pair">
        <div>
            <label>Card used (full number)
                <input name="card_number" class="cardnumber" list="cardList" inputmode="numeric" placeholder="e.g. 5312 6801 2234 4471" value="{{ $entry->card_number && auth()->user()->allows('cards') ? $entry->fullCard() : '' }}" @required(! $entry->exists || auth()->user()->allows('cards'))>
            </label>
            <p class="hint">The card the supplier gave. Search it later by the full number or the last 4.@if ($entry->exists && ! auth()->user()->allows('cards')) Leave empty to keep {{ $entry->maskedCard() }}.@endif</p>
        </div>
        <div>
            <label>Supplier
                <select name="vendor_id" class="vendor" required>
                    <option value="">Choose the supplier</option>
                    @foreach ($vendors as $vendor)
                        <option value="{{ $vendor->id }}" @selected($v('vendor_id', $entry->vendor_id) == $vendor->id)>{{ $vendor->name }}</option>
                    @endforeach
                </select>
            </label>
            <p class="hint">Not in the list? Add a supplier with the button below.</p>
        </div>
    </div>
    <div class="chips cardinfo" hidden></div>
    @if (auth()->user()->allows('vendors'))<p><button type="button" class="linkbtn" data-open="vendorPopup">+ Add a new supplier</button></p>@endif
    <div class="pair">
        <label>Dollars added<input name="dollars" inputmode="decimal" value="{{ $v('dollars', Money::plain($entry->dollar_cents)) }}" required></label>
        <span></span>
        <div>
            <label>Supplier rate (USDT per $) <em>(optional)</em><input name="usdt_rate" inputmode="decimal" placeholder="e.g. 1.03" value="{{ $v('usdt_rate', Money::rate($entry->usdt_rate)) }}"></label>
            <p class="hint">The supplier sees this rate and the bill in USDT.</p>
        </div>
        <div>
            <label>1 USDT = ৳ <em>(optional)</em><input name="usdt_bdt" inputmode="decimal" placeholder="e.g. 125" value="{{ $v('usdt_bdt', Money::plain($entry->usdt_bdt)) }}"></label>
            <p class="hint">Only you see this. It is used for loss and profit.</p>
        </div>
    </div>
    <label class="tick"><input type="checkbox" name="has_fee" value="1" @checked($v('has_fee', (bool) $entry->fee_rate))> The supplier charges a card fee</label>
    <div class="pair feebox" hidden>
        <div>
            <label>Fee (%)<input name="fee_percent" inputmode="decimal" placeholder="e.g. 3" value="{{ $v('fee_percent', $entry->fee_rate ? rtrim($entry->feePercent(), '%') : '') }}"></label>
            <p class="hint">Added to the supplier's bill. The client's bill does not change.</p>
        </div>
        <label class="tick"><input type="checkbox" name="fee_hidden" value="1" @checked($v('fee_hidden', $entry->fee_hidden))> Don't show the fee line to the supplier</label>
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
        <label>Transaction or reference ID<input name="txn_id" placeholder="From Meta billing or the supplier" value="{{ $v('txn_id', $entry->txn_id) }}"></label>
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
