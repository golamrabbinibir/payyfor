<div class="perms">
    @foreach ($parts as $key => [$label, $about])
        <label><input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $has, true))><span><b>{{ $label }}</b><small>{{ $about }}</small></span></label>
    @endforeach
</div>
