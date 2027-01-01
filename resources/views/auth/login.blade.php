@extends('layouts.app')
@section('title', 'Log in')
@section('wrap', 'narrow')
@section('content')
<h1>Log in</h1>
<p class="hil" lang="hil">Sulod sa imo account.</p>
<div data-face-login="{{ route('face.login') }}" data-options="{{ route('face.login.options') }}" hidden style="margin-bottom:16px">
  <button class="btn block" type="button"><span class="btn-col"><x-bi en="Log in with your face" hil="Sulod gamit ang imo guya"/></span></button>
  <p class="small muted" style="margin-top:6px">Works if you set it up before on this device. Your device may ask for a fingerprint or PIN instead.</p>
  <p class="error" role="alert" hidden style="color:var(--bad);font-weight:600"></p>
</div>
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
