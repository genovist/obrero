@extends('layouts.app')
@section('title', 'Enter the code')
@section('wrap', 'narrow')
@section('content')
<h1>Enter the code we sent</h1>
<p class="hil" lang="hil">Isulat ang code nga ginpadala namon.</p>
<p>6 numbers, sent by SMS to <strong>{{ substr($phone, 0, 4) }} {{ substr($phone, 4, 3) }} {{ substr($phone, 7) }}</strong>.</p>
<form method="post" action="{{ $action }}" class="card">
  @csrf
  <div class="field">
    <label for="code">Code</label>
    <input id="code" class="pin" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="\d{6}" maxlength="6" required autofocus>
    <x-field-error name="code"/>
  </div>
  <button class="btn primary block" type="submit">Continue</button>
</form>
@if($resend)
  <form method="post" action="{{ $resend }}" style="margin-top:16px">@csrf
    <p class="small">No SMS after a minute? Check that the number is right, then <button class="linkbtn" type="submit">send a new code</button>.</p>
  </form>
@endif
@endsection
