@php
    $title = 'Your email settings work';
    [$tone, $label, $portal, $staff] = ['ok', 'Test', 'Admin', true];
    $preview = config('app.name') . ' can send email.';
@endphp
@extends('mail.layout')
@section('body')
<p style="margin:0;font-size:15px;line-height:1.6">Good news: {{ config('app.name') }} can send email. Clients, suppliers and team members will now receive their login details and top-up notices.</p>
@include('mail.parts.button', ['url' => url('/admin'), 'label' => 'Open admin'])
@endsection
