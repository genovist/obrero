@extends('layouts.app')
@section('title', 'Employer details')
@section('wrap', 'narrow')
@section('content')
<h1>{{ $profile ? 'Your details' : 'Who is hiring?' }}</h1>
<p>Workers see this before they reply to you. The papers we ask for depend on your answer.</p>
<form method="post" action="{{ route('profile.update') }}" class="card">
  @csrf
  @php($kind = old('kind', $profile?->kind ?? 'household'))
  <fieldset class="field" style="border:0;padding:0">
    <legend style="font-weight:600;margin-bottom:8px">Who is hiring</legend>
    <label class="check"><input type="radio" name="kind" value="household" @checked($kind === 'household')>
      <span><strong>A household</strong><br><span class="small">Repairs, a kasambahay, a caregiver or farm help for your own home or land.</span></span></label>
    <label class="check"><input type="radio" name="kind" value="business" @checked($kind === 'business')>
      <span><strong>A business</strong><br><span class="small">Contractor, hacienda, shop, or any registered company.</span></span></label>
  </fieldset>
  <div class="field"><label for="business_name">Business or hacienda name (businesses only)</label>
    <input id="business_name" type="text" name="business_name" value="{{ old('business_name', $profile?->business_name) }}"><x-field-error name="business_name"/></div>
  <div class="grid cols-2">
    <div class="field"><label for="first_name">Your first name</label>
      <input id="first_name" type="text" name="first_name" value="{{ old('first_name', $profile?->first_name) }}" required><x-field-error name="first_name"/></div>
    <div class="field"><label for="last_name">Last name</label>
      <input id="last_name" type="text" name="last_name" value="{{ old('last_name', $profile?->last_name) }}" required><x-field-error name="last_name"/></div>
  </div>
  <div class="field"><label for="barangay_id">Barangay</label>
    <select id="barangay_id" name="barangay_id" required><option value="">Choose...</option>
      @foreach($barangays as $b)<option value="{{ $b->id }}" @selected(old('barangay_id', $profile?->barangay_id) == $b->id)>{{ $b->label() }}</option>@endforeach
    </select><x-field-error name="barangay_id"/></div>
  <p class="small muted">Your full name, ID and street address are never shown. Workers see your first name and last initial (or your business name) and your barangay.</p>
  @include('partials.contact-fields')
  <button class="btn primary block" type="submit">{{ $profile ? 'Save' : 'Next: send papers' }}</button>
</form>
@if($profile)<p style="margin-top:16px"><a href="{{ route('papers.index') }}">Your papers</a> · Username: {{ $user->username }} · <a href="{{ route('password.edit') }}">Change password</a> · <a href="{{ route('face.edit') }}">Face login</a></p>@endif
@endsection
