@extends('layouts.app')
@section('title', 'Your work')
@section('wrap', 'narrow')
@section('content')
<h1>{{ $profile ? 'Your profile' : 'Tell employers about your work' }}</h1>
<p class="hil" lang="hil">Isugid sa mga employer ang imo obra.</p>
<form method="post" action="{{ route('profile.update') }}" class="card">
  @csrf
  <div class="grid cols-2">
    <div class="field"><label for="first_name">First name</label>
      <input id="first_name" type="text" name="first_name" value="{{ old('first_name', $profile?->first_name) }}" autocomplete="given-name" required><x-field-error name="first_name"/></div>
    <div class="field"><label for="last_name">Last name</label>
      <input id="last_name" type="text" name="last_name" value="{{ old('last_name', $profile?->last_name) }}" autocomplete="family-name" required><x-field-error name="last_name"/></div>
  </div>
  <p class="small muted" style="margin-top:-8px">Use the name on your ID. Employers only see your first name and last initial.</p>
  <div class="field"><label for="birthday">Birthday</label>
    <input id="birthday" type="date" name="birthday" value="{{ old('birthday', $profile?->birthday?->format('Y-m-d')) }}" required><x-field-error name="birthday"/></div>
  <div class="field"><label for="barangay_id"><x-bi en="Your barangay" hil="Imo barangay"/></label>
    <select id="barangay_id" name="barangay_id" required>
      <option value="">Choose...</option>
      @foreach($barangays as $b)<option value="{{ $b->id }}" @selected(old('barangay_id', $profile?->barangay_id) == $b->id)>{{ $b->label() }}</option>@endforeach
    </select><x-field-error name="barangay_id"/></div>
  <fieldset class="field" style="border:0;padding:0">
    <legend style="font-weight:600;margin-bottom:8px"><x-bi en="Your work (choose up to 4)" hil="Imo obra (pili tubtob 4)"/></legend>
    @php($mine = old('trades', $profile?->trades->pluck('id')->all() ?? []))
    <p class="small muted"><x-bi en="Tap a group to see its jobs." hil="Pinduta ang grupo para makita ang mga obra."/></p>
    @foreach($trades as $key => $group)
      @php([$en, $hil] = \App\Models\Trade::CATEGORIES[$key])
      @if(! \App\Models\Trade::isOpen($key))
        {{-- Coming soon: only work the worker already had can be kept or removed here. --}}
        @php($group = $group->whereIn('id', $profile?->trades->pluck('id')->all() ?? []))
        @if($group->isEmpty())
          <div class="group soon"><span class="btn-col"><x-bi :en="$en" :hil="$hil"/></span><x-coming-soon/></div>
          @continue
        @endif
      @endif
      <details class="group" @if($group->whereIn('id', $mine)->isNotEmpty()) open @endif>
        <summary><span class="btn-col"><x-bi :en="$en" :hil="$hil"/></span></summary>
        <div class="chips">
          @foreach($group as $t)
            <label><input type="checkbox" name="trades[]" value="{{ $t->id }}" @checked(in_array($t->id, $mine))><span class="btn-col"><x-bi :en="$t->name" :hil="$t->name_hil"/></span></label>
          @endforeach
        </div>
      </details>
    @endforeach
    <x-field-error name="trades"/><x-field-error name="trades.*"/>
    <p class="small muted" style="margin-top:8px">{{ $trades->only(\App\Models\Trade::OPEN_CATEGORIES)->flatten()->filter->needsLicense()->pluck('name')->join(', ', ' and ') }} need a license or certificate. You'll add it with your papers.</p>
  </fieldset>
  <div class="grid cols-2">
    <div class="field"><label for="years_experience">Years of experience</label>
      <input id="years_experience" type="number" name="years_experience" min="0" max="60" inputmode="numeric" value="{{ old('years_experience', $profile?->years_experience) }}" required><x-field-error name="years_experience"/></div>
    <div class="field"><label for="daily_rate">Daily rate (₱)</label>
      <input id="daily_rate" type="number" name="daily_rate" min="100" max="10000" inputmode="numeric" value="{{ old('daily_rate', $profile?->daily_rate) }}" required><x-field-error name="daily_rate"/></div>
  </div>
  <div class="field"><label for="about">About your work (optional)</label>
    <textarea id="about" name="about" maxlength="600" placeholder="For example: roof framing, cabinets, 2-storey houses. May sariling gamit.">{{ old('about', $profile?->about) }}</textarea></div>
  @include('partials.contact-fields')
  <button class="btn primary block" type="submit">{{ $profile ? 'Save' : 'Next: send papers' }}</button>
</form>

@if($profile)
  <div class="card soft" style="margin-top:20px">
    <h3>Settings</h3>
    <form method="post" action="{{ route('profile.visibility') }}">
      @csrf
      <label class="check"><input type="checkbox" name="available" value="1" @checked($profile->available)> <span>Available for work <span class="hil" lang="hil">Pwede mag-obra</span></span></label>
      <label class="check"><input type="checkbox" name="hidden" value="1" @checked($profile->hidden)> <span>Hide my profile (employers can't find you) <span class="hil" lang="hil">Tago-a ang akon profile</span></span></label>
      <button class="btn small" type="submit">Save settings</button>
    </form>
    <p style="margin-top:12px"><a href="{{ route('papers.index') }}">Your papers</a> · Username: {{ $user->username }} · <a href="{{ route('password.edit') }}">Change password</a> · <a href="{{ route('face.edit') }}">Face login</a></p>
    <p class="small muted">To delete your account or get a copy of your data, call the Obreros safety team. We answer within 15 days.</p>
  </div>
@endif
@endsection
