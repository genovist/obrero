@extends('layouts.app')
@section('title', 'Change your password')
@section('wrap', 'narrow')
@section('content')
<h1>Change your password</h1>
<p class="hil" lang="hil">Bag-uha ang imo password.</p>
@if($forced)
  <div class="notice"><x-bi en="Obreros staff gave you a temporary password. Pick your own password now. Don't share it, not even with Obreros staff." hil="Temporaryo lang ang password nga ginhatag sang Obreros staff. Pili sang imo kaugalingon nga password subong. Indi ini ipakita bisan sa Obreros staff."/></div>
@endif
<form method="post" action="{{ route('password.update') }}" class="card">
  @csrf
  <div class="field">
    <label for="current_password"><x-bi en="{{ $forced ? 'Temporary password' : 'Current password' }}" hil="{{ $forced ? 'Temporaryo nga password' : 'Karon nga password' }}"/></label>
    <input id="current_password" type="password" name="current_password" maxlength="72" autocomplete="current-password" required>
    <x-field-error name="current_password"/>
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
@unless($forced)
<p style="margin-top:20px"><a href="{{ route('face.edit') }}"><x-bi en="Log in with your face instead: set up this phone" hil="Sulod gamit ang imo guya: i-set up ini nga cellphone"/></a></p>
<form method="post" action="{{ route('recovery.new') }}" class="card soft" style="margin-top:20px">
  @csrf
  <h3 style="margin-top:0"><x-bi en="Lost your recovery code?" hil="Nadula ang recovery code?"/></h3>
  <p class="small"><x-bi en="Make a new one. The old code stops working." hil="Maghimo sang bag-o. Indi na mag-obra ang daan nga code."/></p>
  <div class="field">
    <label for="recovery_current"><x-bi en="Current password" hil="Karon nga password"/></label>
    <input id="recovery_current" type="password" name="current_password" maxlength="72" autocomplete="current-password" required>
    <x-field-error name="recovery_password"/>
  </div>
  <button class="btn small" type="submit"><x-bi en="Make a new recovery code" hil="Maghimo sang bag-o nga code"/></button>
</form>
@endunless
@endsection
