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
    <label for="username"><x-bi en="Pick a username" hil="Pili sang username"/></label>
    <input id="username" type="text" name="username" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="20" placeholder="juan.delacruz" value="{{ old('username') }}" required>
    <p class="small muted"><x-bi en="Small letters, numbers, dots or underscores. You'll use it to log in." hil="Gamay nga letra, numero, tuldok ukon underscore. Amo ini ang gamiton mo pag-log in."/></p>
    <x-field-error name="username"/>
  </div>
  <div class="field">
    <label for="phone"><x-bi en="Mobile number (optional)" hil="Numero sang cellphone (kon may ara)"/></label>
    <input id="phone" type="tel" name="phone" inputmode="tel" autocomplete="tel" placeholder="0917 555 0142" value="{{ old('phone') }}">
    <p class="small muted"><x-bi en="No phone? Leave it empty. You can add a relative's number later." hil="Wala cellphone? Pabay-i lang. Pwede mo idugang ang numero sang paryente mo sa ulihi."/></p>
    <x-field-error name="phone"/>
  </div>
  <button class="btn primary block" type="submit"><span class="btn-col"><x-bi en="Continue" hil="Padayon"/></span></button>
  @if(config('services.sms.codes'))
  <p class="small muted" style="margin-top:12px"><x-bi en="If you add a number, we'll send it a 6-number code by SMS." hil="Kon may numero ka, padal-an namon ini sang 6 ka numero nga code."/></p>
  @endif
</form>
<p style="margin-top:16px">Have an account? <a href="{{ route('login') }}">Log in</a></p>
<p class="small muted"><x-bi en="No smartphone? Ask a relative to help, or visit the Obreros desk when it opens at your barangay hall." hil="Wala smartphone? Magpabulig sa paryente, ukon magkadto sa Obreros desk sa inyo barangay hall."/></p>
@endsection
