@extends('layouts.app')
@section('title', 'Change your PIN')
@section('wrap', 'narrow')
@section('content')
<h1>Change your PIN</h1>
<p class="hil" lang="hil">Bag-uha ang imo PIN.</p>
@if($forced)
  <div class="notice"><x-bi en="Obrero staff gave you a temporary PIN. Pick your own PIN now. Don't share it, not even with Obrero staff." hil="Temporaryo lang ang PIN nga ginhatag sang Obrero staff. Pili sang imo kaugalingon nga PIN subong. Indi ini pag-ipakita bisan sa Obrero staff."/></div>
@endif
<form method="post" action="{{ route('pin.update') }}" class="card">
  @csrf
  <div class="field">
    <label for="current_pin"><x-bi en="{{ $forced ? 'Temporary PIN' : 'Current PIN' }}" hil="{{ $forced ? 'Temporaryo nga PIN' : 'Karon nga PIN' }}"/></label>
    <input id="current_pin" class="pin" type="password" name="current_pin" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="current-password" required>
    <x-field-error name="current_pin"/>
  </div>
  <div class="field">
    <label for="pin"><x-bi en="New PIN" hil="Bag-o nga PIN"/></label>
    <input id="pin" class="pin" type="password" name="pin" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="new-password" required>
    <x-field-error name="pin"/>
  </div>
  <div class="field">
    <label for="pin_confirmation"><x-bi en="Type the new PIN again" hil="I-type liwat ang bag-o nga PIN"/></label>
    <input id="pin_confirmation" class="pin" type="password" name="pin_confirmation" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="new-password" required>
  </div>
  <button class="btn primary block" type="submit"><x-bi en="Save new PIN" hil="I-save ang bag-o nga PIN"/></button>
</form>
@endsection
