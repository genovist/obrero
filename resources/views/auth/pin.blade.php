@extends('layouts.app')
@section('title', 'Make a PIN')
@section('wrap', 'narrow')
@section('content')
<h1>Make a 6-digit PIN</h1>
<p class="hil" lang="hil">Maghimo sang 6 ka numero nga PIN.</p>
<p>You'll use this with your mobile number to log in. Don't share it, not even with Obrero staff.</p>
<form method="post" action="{{ route('signup.store') }}" class="card">
  @csrf
  <div class="field">
    <label for="pin">PIN</label>
    <input id="pin" class="pin" type="password" name="pin" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="new-password" required>
    <x-field-error name="pin"/>
  </div>
  <div class="field">
    <label for="pin_confirmation">Type the PIN again</label>
    <input id="pin_confirmation" class="pin" type="password" name="pin_confirmation" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="new-password" required>
  </div>
  <label class="check"><input type="checkbox" name="adult" value="1" required> <span>I am 18 years old or older.</span></label>
  <label class="check"><input type="checkbox" name="terms" value="1" required> <span>I agree to the <a href="{{ route('terms') }}" target="_blank">Terms of Use</a>.</span></label>
  <label class="check"><input type="checkbox" name="consent" value="1" required>
    <span>I allow Obrero to keep my ID and clearance to verify me, as explained in the <a href="{{ route('privacy') }}" target="_blank">Privacy policy</a>.
    <span class="hil" lang="hil">Ginatugutan ko ang Obrero nga tipigan ang akon ID kag clearance.</span></span></label>
  <x-field-error name="adult"/><x-field-error name="terms"/><x-field-error name="consent"/>
  <button class="btn primary block" type="submit">Create account</button>
</form>
@endsection
