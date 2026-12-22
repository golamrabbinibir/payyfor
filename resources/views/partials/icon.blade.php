@php
    $paths = [
        'plus' => 'M12 5v14M5 12h14', 'download' => 'M12 4v11M7 10l5 5 5-5M5 20h14', 'upload' => 'M12 16V5M7 10l5-5 5 5M5 20h14',
        'user' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0', 'trash' => 'M4 7h16M10 4h4M6 7l1 13h10l1-13',
        'pen' => 'M4 20l4-1L19 8l-3-3L5 16zM14 7l3 3',
        'coins' => 'M9 14a5 5 0 100-10 5 5 0 000 10zM15 20a5 5 0 100-10 5 5 0 000 10z',
    ];
@endphp
<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $paths[$name] }}"/></svg>
