@php
    $paths = [
        'phone' => 'M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z',
        'chat' => 'M4 20l1.3-4A8 8 0 1112 20a8 8 0 01-2.7-1.2z',
        'send' => 'M21 4L3 11l7 3 3 7 8-17zM10 14l5-5',
        'mail' => 'M3 6h18v12H3zM3 7l9 7 9-7',
        'like' => 'M7 11v9H4v-9h3zm0 0l4-8c2 0 3 1 2 4l-.5 2H19a2 2 0 012 2.4l-1.4 7a2 2 0 01-2 1.6H7',
        'pin' => 'M12 21s-7-6-7-11a7 7 0 0114 0c0 5-7 11-7 11zM12 12a2 2 0 100-4 2 2 0 000 4z',
    ];
@endphp
<svg class="ci" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $paths[$name] }}"/></svg>