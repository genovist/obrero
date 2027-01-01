@extends('layouts.app')
@section('title', $invitation->isPasswordReset() ? 'Set a new password' : 'Activate your account')
@section('wrap', 'narrow')
@section('content')
@if($invitation->isPasswordReset())
  <h1>Set a new password</h1>
  <p class="hil" lang="hil">Maghimo sang bag-o nga password.</p>
@else
  <h1>Activate your account</h1>
  <p class="hil" lang="hil">I-activate ang imo account.</p>
@endif
<form method="post" action="{{ route('invitation.accept', $token) }}" class="card">
  @csrf
  <p><strong>{{ $invitation->name }}</strong><br>{{ $invitation->position }}, {{ $invitation->office() }}<br><span class="small muted">{{ $invitation->email }}</span></p>
  @if($invitation->isPasswordReset())
    <p class="small">Username: <strong>{{ $invitation->user->username }}</strong></p>
  @else
    <p class="small muted"><x-bi en="Your name, position and office are shown beside every paper you approve. Something wrong? Ask for a corrected invitation before you continue." hil="Makita ang imo ngalan, posisyon kag opisina sa kada papeles nga imo aprobahan. May sala? Magpangayo anay sang husto nga imbitasyon."/></p>
    <div class="field">
      <label for="username"><x-bi en="Pick a username" hil="Pili sang username"/></label>
      <input id="username" type="text" name="username" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="20" placeholder="maria.santos" value="{{ old('username') }}" required>
      <x-field-error name="username"/>
    </div>
  @endif
  <div class="field">
    <label for="password"><x-bi en="Password (at least 12 characters)" hil="Password (indi magnubo sa 12 ka letra)"/></label>
    <input id="password" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
    <x-field-error name="password"/>
  </div>
  <div class="field">
    <label for="password_confirmation"><x-bi en="Type the password again" hil="I-type liwat ang password"/></label>
    <input id="password_confirmation" type="password" name="password_confirmation" minlength="12" maxlength="72" autocomplete="new-password" required>
  </div>
  @include('partials.agreement-boxes', ['role' => 'staff'])
  <label class="check"><input type="checkbox" name="confidential" value="1" required>
    <span>I will open people's IDs and papers only to check them for my office, and I won't copy or share them.
    <span class="hil" lang="hil">Buksan ko lang ang ID kag papeles sang mga tawo para usisaon, kag indi ko ini kopyahon ukon ipakita sa iban.</span></span></label>
  <x-field-error name="confidential"/>
  <button class="btn primary block" type="submit"><span class="btn-col">@if($invitation->isPasswordReset())<x-bi en="Save new password" hil="I-save ang bag-o nga password"/>@else<x-bi en="Activate account" hil="I-activate ang account"/>@endif</span></button>
</form>
@endsection
