@if ($due > 0)
    <span class="amount owe">{{ \App\Support\Money::taka($due) }}</span>
@elseif ($due < 0)
    <span class="amount adv">{{ \App\Support\Money::taka(-$due) }} advance</span>
@else
    <span class="amount clear">Paid</span>
@endif
