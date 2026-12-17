@extends('layouts.app')
@section('title', 'Report a problem')
@section('wrap', 'narrow')
@section('content')
<h1>Report a problem</h1>
<p><span class="badge">Private · Pribado</span> This does not appear on anyone's profile. We never tell the other person who reported.</p>
<form method="post" action="{{ route('reports.store', $subject) }}" class="card">
  @csrf
  <p>About: <strong>{{ $subject->isEmployer() ? $subject->employerProfile?->displayName() : $subject->publicName() }}</strong></p>
  <fieldset style="border:0;padding:0;margin:0 0 12px"><legend style="font-weight:600;margin-bottom:8px">What happened? <span class="hil" lang="hil">Ano ang natabo?</span></legend>
    @foreach(\App\Models\Report::TYPES as $key => [$en, $hil])
      <label class="check"><input type="radio" name="type" value="{{ $key }}" required> <span><x-bi :en="$en" :hil="$hil"/></span></label>
    @endforeach
    <x-field-error name="type"/>
  </fieldset>
  <div class="field"><label for="details">Tell us more, in any language</label><textarea id="details" name="details"></textarea></div>
  <button class="btn primary block" type="submit">Send report</button>
</form>
<p class="small" style="margin-top:12px"><strong>In danger now?</strong> Call 911, your barangay hall, or the DOLE hotline 1349.</p>
@endsection
