@extends('layouts.app')
@section('title', 'Log in')
@section('wrap', 'narrow')
@section('content')
<h1>Log in</h1>
<p class="hil" lang="hil">Sulod sa imo account.</p>
<form method="post" action="{{ route('login.attempt') }}" class="card">
  @csrf
  <div class="field">
    <label for="login"><x-bi en="Username or mobile number" hil="Username ukon numero sang cellphone"/></label>
    <input id="login" type="text" name="login" maxlength="120" autocomplete="username" autocapitalize="none" spellcheck="false" value="{{ old('login') }}" required>
    <x-field-error name="login"/>
  </div>
  <div class="field">
    <label for="password"><x-bi en="Password" hil="Password"/></label>
    <input id="password" type="password" name="password" maxlength="72" autocomplete="current-password" required>
    <x-field-error name="password"/>
  </div>
  <button class="btn primary block" type="submit"><x-bi en="Log in" hil="Sulod"/></button>
</form>
<p style="margin-top:16px"><a href="{{ route('recover') }}"><x-bi en="Forgot your password?" hil="Nalipatan ang password?"/></a></p>
<p>New to Obreros? <a href="{{ route('signup') }}">Register, free</a></p>
@endsection
