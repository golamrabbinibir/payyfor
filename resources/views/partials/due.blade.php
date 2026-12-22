@if ($due > 0)
    <span class="amount owe">{{ \App\Support\Money::in($currency ?? 'BDT', $due) }}</span>
@elseif ($due < 0)
    <span class="amount adv">{{ \App\Support\Money::in($currency ?? 'BDT', -$due) }} advance</span>
@else
    <span class="amount clear">Paid</span>
@endif
