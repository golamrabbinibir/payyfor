@extends('layouts.app')
@section('title', 'Website')
@section('section', 'Account')
@section('content')
@php use App\Support\Site; @endphp
<div class="head"><div><h1>Website</h1><p class="muted">What visitors of payyfor.com see. An empty box uses the standard words, or is left out.</p></div><a class="btn outline" href="{{ route('landing') }}" target="_blank" rel="noopener">View website</a></div>
<section class="card block">
    <h2 class="first">Words and contact</h2>
    <form method="post" action="{{ route('admin.website.save') }}" class="stack">
        @csrf
        <div class="pair">
            @foreach (Site::FIELDS as $key => [$label, $standard, $max])
                <label>{{ $label }}
                    @if ($max > 200)<textarea name="{{ $key }}" rows="3" maxlength="{{ $max }}" placeholder="{{ $standard }}">{{ old($key, \App\Support\Setting::get($key)) }}</textarea>
                    @else<input name="{{ $key }}" maxlength="{{ $max }}" value="{{ old($key, \App\Support\Setting::get($key)) }}" placeholder="{{ $standard }}">@endif
                </label>
            @endforeach
        </div>
        <button>Save website</button>
    </form>
</section>
<section class="card block" id="clients">
    <h2 class="first">Client list <span class="muted">{{ count($clients) }}</span></h2>
    <p class="muted">Shown near the bottom of the website. Only what you add here appears; your customer accounts are never listed by themselves. Add a client only if they are happy to be shown.</p>
    <form method="post" action="{{ route('admin.website.clients.add') }}" enctype="multipart/form-data" class="stack">
        @csrf
        <div class="pair">
            <label>Client or shop name<input name="name" maxlength="80" value="{{ old('name') }}"></label>
            <label>Their website (optional)<input type="url" name="url" maxlength="200" value="{{ old('url') }}" placeholder="https://"></label>
        </div>
        <label>Logo (you can choose many at once)<input type="file" name="logos[]" accept=".png,.jpg,.jpeg,.webp" multiple></label>
        <button>Add to list</button>
    </form>
    <div class="clientgrid">
        @foreach ($clients as $client)
            <div>
                @if ($logo = Site::logoUrl($client))<img src="{{ $logo }}" alt="">@else<b>{{ $client['name'] }}</b>@endif
                <small>{{ $client['name'] }}</small>
                <form method="post" action="{{ route('admin.website.clients.remove', $client['id']) }}" onsubmit="return confirm('Remove from the list?')">@csrf @method('delete')<button class="danger">Remove</button></form>
            </div>
        @endforeach
    </div>
</section>
@endsection
