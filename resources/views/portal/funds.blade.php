@php use App\Support\Money; @endphp
<div class="feedhead">
    <div>
        <h1>Ad fund history</h1>
        <p class="total">Total added <b>{{ Money::usd($totals['dollars']) }}</b></p>
    </div>
</div>
@include('portal.feed', ['items' => $feed->where('kind', 'topup'), 'empty' => 'No top-ups yet.'])
@include('partials.statement', ['account' => auth()->user(), 'viewer' => 'client', 'canDelete' => false, 'showPayments' => false, 'showHistory' => false])
