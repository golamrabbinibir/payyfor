@php
    $kind = $user->isAdmin() ? 'team' : ($user->role === 'vendor' ? 'supplier' : $user->role);
    $title = 'Welcome aboard, ' . $user->name;
    [$tone, $label] = ['ok', 'Account'];
    $staff = $user->isAdmin();
    $portal = $user->isAdmin() ? 'Team' : ($user->role === 'vendor' ? 'Supplier portal' : 'Advertising portal');
    $portalUrl = $user->loginUrl();
    $preview = 'Your login details for ' . config('app.name');
@endphp
@extends('mail.layout')
@section('body')
<p style="margin:0 0 12px;font-size:15px;line-height:1.6">Hello {{ $user->name }},</p>
<p style="margin:0 0 12px;font-size:15px;line-height:1.6">Your {{ config('app.name') }} {{ $kind }} account has been created. Use the details below to log in.</p>
@include('mail.parts.rows', ['rows' => ['Email' => $user->email]])
@include('mail.parts.highlight', ['caption' => 'Temporary password', 'value' => $password])
@include('mail.parts.button', ['url' => $user->loginUrl(), 'label' => 'Log in to your account'])
<p style="margin:14px 0 0;font-size:13px;line-height:1.6;color:#6d6a7c">You will set your own password the first time you log in. Please do not share this email with anyone.</p>
@endsection
