@php $percent = $billed > 0 ? min(100, max(0, (int) round($paid * 100 / $billed))) : 0; @endphp
<span class="bar" role="img" aria-label="{{ $percent }} percent paid"><i style="width:{{ $percent }}%"></i></span>
