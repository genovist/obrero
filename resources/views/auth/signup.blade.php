@extends('layouts.app')
@section('title', 'Register')
@section('wrap', 'narrow')
@section('content')
<h1>Work that's close to home.</h1>
<p class="hil" lang="hil">Obra nga malapit sa inyo.</p>
<form method="post" action="{{ route('signup.send') }}" class="card" style="margin-top:16px">
  @csrf
  <fieldset class="field" style="border:0;padding:0;margin:0 0 16px">
    <legend style="font-weight:600;margin-bottom:8px">I am...</legend>
    @php($picked = old('role', $role))
    <label class="check"><input type="radio" name="role" value="worker" @checked($picked !== 'employer') required>
      <span><x-bi en="Looking for work" hil="Nagapangita sang obra"/></span></label>
    <label class="check"><input type="radio" name="role" value="employer" @checked($picked === 'employer')>
      <span><x-bi en="Hiring a worker" hil="Nagapangita sang trabahador"/></span></label>
  </fieldset>
  <div class="field">
    <label for="phone"><x-bi en="Mobile number" hil="Numero sang cellphone"/></label>
    <input id="phone" type="tel" name="phone" inputmode="tel" autocomplete="tel" placeholder="0917 555 0142" value="{{ old('phone') }}" required>
    <x-field-error name="phone"/>
  </div>
  @if(config('services.sms.codes'))
  <button class="btn primary block" type="submit"><span class="btn-col"><x-bi en="Send me a code" hil="Padal-i ako sang code"/></span></button>
  <p class="small muted" style="margin-top:12px">We'll send a 6-number code by SMS. No email or password needed.</p>
  @else
  <button class="btn primary block" type="submit"><span class="btn-col"><x-bi en="Continue" hil="Padayon"/></span></button>
  <p class="small muted" style="margin-top:12px"><x-bi en="Use your own number. Obrero staff will call or text it before your account is verified." hil="Gamita ang imo kaugalingon nga numero. Tawgan ukon i-text ini sang Obrero staff antes ma-verify ang imo account."/></p>
  @endif
</form>
<p style="margin-top:16px">Have an account? <a href="{{ route('login') }}">Log in</a></p>
<p class="small muted">No smartphone? Ask a relative to help, or visit the Obrero desk when it opens at your barangay hall.</p>
@endsection
