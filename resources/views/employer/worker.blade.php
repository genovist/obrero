@extends('layouts.app')
@section('title', $profile->first_name)
@section('wrap', 'narrow')
@section('content')
<p><a href="{{ route('workers.index') }}">← Find workers</a></p>
<article class="card">
  <div class="row"><div class="avatar" aria-hidden="true">{{ $profile->initials() }}</div>
    <div><h1 style="margin:0">{{ $profile->first_name }} {{ mb_substr($profile->last_name, 0, 1) }}.</h1>
      <span class="badge good">✓ Verified by Obreros</span> @foreach($licenses as $l)<span class="badge good">Licensed</span>@endforeach</div></div>
  <p style="margin-top:12px">{{ $profile->trades->pluck('name')->join(', ') }} · {{ $profile->years_experience }} years · <strong>₱{{ number_format($profile->daily_rate) }}/day</strong><br>
    {{ $profile->barangay?->label() }}, Victorias City · {{ $profile->available ? 'Available now' : 'Busy at the moment' }}</p>
  @if($profile->about)<p style="white-space:pre-line">{{ $profile->about }}</p>@endif
  @if($photos->isNotEmpty())
    <div class="grid cols-3">@foreach($photos as $p)<img class="thumb" style="width:100%;height:140px" src="{{ route('papers.show', $p) }}" alt="Work by {{ $profile->first_name }}">@endforeach</div>
  @endif
  <p class="small muted" style="margin-top:12px">Papers verified by Obreros staff on {{ $profile->verified_at?->format('j M Y') }}.</p>
</article>

<div class="card" style="margin-top:16px">
  <h2>Message {{ $profile->first_name }}</h2>
  @if($canContact)
    <form method="post" action="{{ route('workers.contact', $worker) }}">
      @csrf
      <div class="field"><label for="body">What's the job?</label>
        <textarea id="body" name="body" required placeholder="Kumusta {{ $profile->first_name }}, we need help with... Start date, number of days, rate.">{{ old('body') }}</textarea><x-field-error name="body"/></div>
      <button class="btn primary" type="submit">Send message</button>
    </form>
    <p class="small muted" style="margin-top:10px">Free while we're starting out. Once you agree on the work, keep a written record of the dates and pay. Avoid paying more than a small advance before work starts.</p>
  @else
    <p>You can message workers once your papers are verified. <a href="{{ route('papers.index') }}">Check your papers</a></p>
  @endif
</div>
<p class="small" style="margin-top:12px"><a href="{{ route('reports.create', $worker) }}">Report a problem with this profile</a></p>
@endsection
