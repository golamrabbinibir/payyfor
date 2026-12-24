@php $icon = \App\Support\Brand::url('support'); @endphp
<button type="button" class="chatfab {{ $icon ? 'own' : '' }}">@if ($icon)<img src="{{ $icon }}" alt="">@else💬 @endif Live chat <b hidden></b></button>
<section class="chatpanel" hidden>
    <div class="chathead"><div><strong>Live chat</strong><small>{{ config('app.name') }} support</small></div><button type="button" class="x chatclose" aria-label="Close chat">✕</button></div>
    @include('partials.chat-box', ['url' => route('chat.mine')])
</section>
