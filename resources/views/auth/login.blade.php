@extends('layouts.app')
@section('title', 'Log in')
@section('wrap', 'narrow')
@section('content')
<h1>Log in</h1>
<p class="hil" lang="hil">Sulod sa imo account.</p>
<form method="post" action="{{ route('login.attempt') }}" class="card">
  @csrf
  <div class="field">
    <label for="phone"><x-bi en="Mobile number" hil="Numero sang cellphone"/></label>
    <input id="phone" type="tel" name="phone" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" required>
    <x-field-error name="phone"/>
  </div>
  <div class="field">
    <label for="pin">6-digit PIN</label>
    <input id="pin" class="pin" type="password" name="pin" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="current-password" required>
    <x-field-error name="pin"/>
  </div>
  <button class="btn primary block" type="submit">Log in</button>
</form>
<p style="margin-top:16px">New to Obrero? <a href="{{ route('signup') }}">Register, free</a></p>
<p class="small muted">Forgot your PIN? Call the Obrero safety team and we'll help you reset it after checking it's you.</p>
@endsection
