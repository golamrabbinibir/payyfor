@extends('layouts.app')
@section('title', 'Settings')
@section('section', 'Account')
@section('content')
<div class="head"><div><h1>Settings</h1><p class="muted">Your logos and icons. PNG, JPG or WebP, up to 2 MB.</p></div><a class="btn outline" href="{{ route('profile.edit') }}">Back to profile</a></div>
<div class="brandgrid">
    @foreach ($kinds as $kind => [$label, $about])
        @php $current = \App\Support\Brand::url($kind); @endphp
        <section class="card">
            <h2 class="first">{{ $label }}</h2>
            <p class="muted">{{ $about }}</p>
            <div class="brandbox">@if ($current)<img src="{{ $current }}" alt="{{ $label }}">@else<span class="muted">Standard one in use</span>@endif</div>
            <form method="post" action="{{ route('admin.settings.store', $kind) }}" enctype="multipart/form-data">
                @csrf
                <input type="file" name="picture" accept="{{ $kind === 'appicon' ? 'image/png' : 'image/png,image/jpeg,image/webp' }}" required>
                <button>Upload</button>
            </form>
            @if ($current)
                <form method="post" action="{{ route('admin.settings.destroy', $kind) }}">@csrf @method('delete')<button class="linkbtn">Remove</button></form>
            @endif
        </section>
    @endforeach
</div>
@endsection
