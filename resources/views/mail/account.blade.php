<p>Hello {{ $user->name }},</p>
<p>Your {{ config('app.name') }} {{ $user->isAdmin() ? 'team' : $user->role }} account is ready.</p>
<p>
    Login page: <a href="{{ $user->loginUrl() }}">{{ $user->loginUrl() }}</a><br>
    Email: {{ $user->email }}<br>
    Temporary password: <strong>{{ $password }}</strong>
</p>
<p>You will be asked to set a new password the first time you log in.</p>
