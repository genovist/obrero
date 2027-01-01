@extends('layouts.app')
@section('title', 'Link no longer works')
@section('wrap', 'narrow')
@section('content')
<h1>This link no longer works</h1>
<p><x-bi en="It was already used, replaced by a newer one, cancelled, or is more than 7 days old." hil="Nagamit na ini, nabuslan sang bag-o, ginkanselar, ukon sobra na sa 7 ka adlaw."/></p>
<p><x-bi en="Ask the person who invited you to send a new link. Already activated your account? Just log in." hil="Magpangayo sang bag-o nga link sa nag-imbitar sa imo. Kon aktibo na ang imo account, mag-log in lang."/></p>
<p><a class="btn primary" href="{{ route('login') }}">Log in</a></p>
@endsection
