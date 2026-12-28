@extends('layouts.app')
@section('title', 'Review')
@section('content')
<p><a href="{{ route('admin.queue', ['tab' => $subject->isWorker() ? 'workers' : 'employers']) }}">← Queue</a></p>
<div class="row spread">
  <div><h1 style="margin:0">{{ $profile->fullName() }}</h1>
    <p class="muted">@if($subject->isWorker())Born {{ $profile->birthday?->format('j M Y') }} · {{ $profile->trades->pluck('name')->join(', ') }}, {{ $profile->years_experience }} years ·@else{{ ucfirst($profile->kind) }}@if($profile->business_name) · {{ $profile->business_name }}@endif ·@endif
      {{ $profile->barangay?->label() }} · {{ $subject->prettyPhone() }}</p></div>
  <span class="badge">{{ $profile->status }}</span>
</div>
@unless($subject->phoneConfirmed())
<div class="notice bad small"><strong>Number not confirmed by SMS.</strong> Call or text {{ $subject->prettyPhone() }} and check that the person who answers is {{ $profile->first_name }} before you approve.</div>
@endunless
<div class="notice small">Checklist: the name matches on every paper · the clearance is under 6 months old · photos are legible · the barangay is in Victorias City. For licensed trades, check the number against TESDA, PRC or LTO. <strong>Every view is logged.</strong></div>
@error('approve')<div class="notice bad">{{ $message }}</div>@enderror
<div class="grid cols-2">
  @foreach($documents as $d)
    <div class="card {{ in_array($d->type, $required, true) ? '' : 'soft' }}">
      <div class="row spread"><h3 style="margin:0">{{ $d->label() }}</h3>
        <span class="badge {{ ['cleared' => 'good', 'returned' => 'bad', 'pending' => 'warn'][$d->status] ?? '' }}">{{ $d->status }}</span></div>
      @if($d->license_number)<p class="small">No. {{ $d->license_number }} · valid until {{ $d->valid_until?->format('j M Y') }}</p>@endif
      @if(str_starts_with($d->mime, 'image/'))
        <img class="review-img" style="margin:10px 0" src="{{ route('papers.show', [$d, 'reason' => 'Verification queue']) }}" alt="{{ $d->label() }} of {{ $profile->fullName() }}">
      @else
        <p><a href="{{ route('papers.show', [$d, 'reason' => 'Verification queue']) }}" target="_blank">Open PDF</a></p>
      @endif
      @if($d->reason)<p class="small"><strong>Returned because:</strong> {{ $d->reason }}</p>@endif
      <form method="post" action="{{ route('admin.documents.review', $d) }}" class="stack">
        @csrf
        <button class="btn small good" name="decision" value="cleared" type="submit">Clear</button>
        <div class="row"><label for="reason-{{ $d->id }}" class="small" style="margin:0">Or return it, with a reason the person will read:</label>
          <input id="reason-{{ $d->id }}" type="text" name="reason" placeholder="The photo is blurry and we can't read the date.">
          <button class="btn small danger" name="decision" value="returned" type="submit">Return</button></div>
      </form>
    </div>
  @endforeach
</div>
<div class="row" style="margin-top:20px">
  <form method="post" action="{{ route('admin.approve', $subject) }}">@csrf<button class="btn primary" type="submit">Approve: mark verified</button></form>
  <form method="post" action="{{ route('admin.reject', $subject) }}" class="row">@csrf
    <label for="reject-reason" style="margin:0">Reject with reason</label>
    <input id="reject-reason" type="text" name="reason" required style="max-width:320px">
    <button class="btn danger" type="submit">Reject</button></form>
</div>
@endsection
