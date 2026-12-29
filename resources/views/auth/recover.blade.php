@extends('layouts.app')
@section('title', 'Forgot password')
@section('wrap', 'narrow')
@section('content')
<h1>Forgot your password?</h1>
<p class="hil" lang="hil">Nalipatan ang password?</p>
<p><x-bi en="Use the recovery code you wrote down when you signed up." hil="Gamita ang recovery code nga ginsulat mo sang nag-sign up ka."/></p>
<form method="post" action="{{ route('recover.attempt') }}" class="card">
  @csrf
  <div class="field">
    <label for="login"><x-bi en="Username or mobile number" hil="Username ukon numero sang cellphone"/></label>
    <input id="login" type="text" name="login" autocomplete="username" autocapitalize="none" value="{{ old('login') }}" required>
    <x-field-error name="login"/>
  </div>
  <div class="field">
    <label for="code"><x-bi en="Recovery code" hil="Recovery code"/></label>
    <input id="code" type="text" name="code" autocapitalize="characters" autocomplete="off" placeholder="K7QX-M2PA-9RTD" value="{{ old('code') }}" required>
    <x-field-error name="code"/>
  </div>
  <div class="field">
    <label for="password"><x-bi en="New password" hil="Bag-o nga password"/></label>
    <input id="password" type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
    <x-field-error name="password"/>
  </div>
  <div class="field">
    <label for="password_confirmation"><x-bi en="Type the new password again" hil="I-type liwat ang bag-o nga password"/></label>
    <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required>
  </div>
  <button class="btn primary block" type="submit"><x-bi en="Save new password" hil="I-save ang bag-o nga password"/></button>
</form>
<p class="small muted" style="margin-top:16px"><x-bi en="Lost the code too? Bring a valid ID to Obreros staff. After checking it's you, they give you a temporary password." hil="Nadula man ang code? Dal-a ang imo valid ID sa Obreros staff. Pagkatapos nila usisa, hatagan ka nila sang temporaryo nga password."/></p>
@endsection
