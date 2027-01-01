{{-- Only for a supplier the owner has allowed: top-ups still waiting for a USDT rate. --}}
@php
    use App\Support\Money;
    $waiting = auth()->user()->can_rate ? auth()->user()->entries()->awaitingRate()->latest('entry_date')->latest('id')->get() : collect();
@endphp
@if ($waiting->count())
    <div class="card ratebox" id="set-rate">
        <h2>Set your USDT rate <span class="muted">{{ $waiting->count() }} waiting</span></h2>
        <p class="muted">Check the rate before saving. After that only PayyFor can change it.</p>
        @error('usdt_rate')<p class="info">{{ $message }}</p>@enderror
        @foreach ($waiting as $entry)
            <form method="post" action="{{ route('portal.rate', $entry->id) }}" onsubmit="return confirm('Save ' + this.usdt_rate.value + ' USDT per $ for {{ Money::usd($entry->dollar_cents) }}?')">
                @csrf @method('patch')
                <span><b class="mono">Card {{ $entry->maskedCard() }}</b><small>{{ $entry->entry_date->format('d M Y') }} · {{ Money::usd($entry->dollar_cents) }}@if ($entry->showsFee()) · fee {{ $entry->feePercent() }}@endif</small></span>
                <input name="usdt_rate" inputmode="decimal" pattern="\d{1,3}(\.\d{1,4})?" placeholder="USDT per $" aria-label="USDT rate per dollar" required>
                <button>Save</button>
            </form>
        @endforeach
    </div>
@endif
