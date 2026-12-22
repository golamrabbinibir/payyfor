@php use App\Support\Money; @endphp
<div class="feedhead">
    <div>
        <h1>Payment history</h1>
        <p class="total">Total paid <b>{{ Money::taka($totals['paid']) }}</b></p>
    </div>
    <a class="btn" href="{{ route('portal.bills') }}">Pay bill</a>
</div>
@include('portal.feed', ['items' => $feed->where('kind', 'payment'), 'empty' => 'No payments yet.'])
