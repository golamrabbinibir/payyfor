@extends('layouts.app')
@section('title', $entry->exists ? 'Edit sale' : 'New sale')
@section('content')
@php use App\Support\Money; @endphp
<h1>{{ $entry->exists ? 'Edit sale ' . $entry->reference : 'New sale' }}</h1>
<form class="card" method="post" autocomplete="off"
      action="{{ $entry->exists ? route('admin.entries.update', $entry) : route('admin.entries.store') }}">
    @csrf
    @if ($entry->exists) @method('put') @endif
    <div class="grid">
        <label>Date<input type="date" name="entry_date" value="{{ old('entry_date', $entry->entry_date?->format('Y-m-d')) }}" required></label>
        <label>Client
            <select name="client_id" required>
                <option value="">Select client</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('client_id', $entry->client_id) == $client->id)>{{ $client->name }} ({{ $client->email }})</option>
                @endforeach
            </select>
        </label>
        <label>Vendor / supplier
            <select name="vendor_id" required>
                <option value="">Select vendor</option>
                @foreach ($vendors as $vendor)
                    <option value="{{ $vendor->id }}" @selected(old('vendor_id', $entry->vendor_id) == $vendor->id)>{{ $vendor->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Ad account name<input name="ad_account_name" value="{{ old('ad_account_name', $entry->ad_account_name) }}" required></label>
        <label>Ad account ID<input name="ad_account_id" value="{{ old('ad_account_id', $entry->ad_account_id) }}" required></label>
        <label>Business Manager<input name="bm_name" value="{{ old('bm_name', $entry->bm_name) }}"></label>
        <label>BM ID<input name="bm_id" value="{{ old('bm_id', $entry->bm_id) }}"></label>
        <label>Card number<input name="card_number" inputmode="numeric" value="{{ $entry->exists ? $entry->fullCard() : '' }}" required></label>
        <label>Dollars ($)<input name="dollars" inputmode="decimal" value="{{ old('dollars', Money::plain($entry->dollar_cents)) }}" required></label>
        <label>Buying rate (৳ per $), can be added later<input name="buy_rate" inputmode="decimal" value="{{ old('buy_rate', Money::plain($entry->buy_rate)) }}"></label>
        <label>Selling rate (৳ per $)<input name="sell_rate" inputmode="decimal" value="{{ old('sell_rate', Money::plain($entry->sell_rate)) }}" required></label>
        <label>Status
            <select name="status">
                @foreach (\App\Models\Entry::STATUSES as $status)
                    <option value="{{ $status }}" @selected(old('status', $entry->status) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <p><label>Note (only admin sees this)<textarea name="note" rows="2">{{ old('note', $entry->note) }}</textarea></label></p>
    <button>Save sale</button>
    <a class="btn light" href="{{ route('admin.entries.index') }}">Cancel</a>
</form>
@endsection
