@extends('layouts.app')
@section('title', 'Make a password')
@section('wrap', 'narrow')
@section('content')
<h1>Make a password</h1>
<p class="hil" lang="hil">Maghimo sang password.</p>
<p><x-bi en="At least 8 characters. Three words you'll remember work well, like mangga ulan bisikleta. Don't share it, not even with Obreros staff." hil="Indi magnubo sa 8 ka letra. Maayo ang tatlo ka tinaga nga madumdoman mo. Indi ini ipakita bisan sa Obreros staff."/></p>
<form method="post" action="{{ route('signup.store') }}" class="card">
  @csrf
  <p class="small">Username: <strong>{{ $username }}</strong></p>
  <div class="field">
    <label for="password"><x-bi en="Password" hil="Password"/></label>
    <input id="password" type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
    <x-field-error name="password"/>
  </div>
  <div class="field">
    <label for="password_confirmation"><x-bi en="Type the password again" hil="I-type liwat ang password"/></label>
    <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required>
  </div>
  <label class="check"><input type="checkbox" name="adult" value="1" required> <span>I am 18 years old or older.</span></label>
  <label class="check"><input type="checkbox" name="terms" value="1" required> <span>I agree to the <a href="{{ route('terms') }}" target="_blank">Terms of Use</a>.</span></label>
  <label class="check"><input type="checkbox" name="consent" value="1" required>
    <span>I allow Obreros to keep my ID and clearance to verify me, as explained in the <a href="{{ route('privacy') }}" target="_blank">Privacy policy</a>.
    <span class="hil" lang="hil">Ginatugutan ko ang Obreros nga tipigan ang akon ID kag clearance.</span></span></label>
  <x-field-error name="adult"/><x-field-error name="terms"/><x-field-error name="consent"/>
  <button class="btn primary block" type="submit"><x-bi en="Create account" hil="Himua ang account"/></button>
</form>
@endsection
