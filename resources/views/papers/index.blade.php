@extends('layouts.app')
@section('title', 'Your papers')
@section('wrap', 'narrow')
@section('content')
@php($isWorker = auth()->user()->isWorker())
<h1>Upload your papers</h1>
<p class="hil" lang="hil">I-upload ang imo mga papeles.</p>
<p>All of these are required before {{ $isWorker ? 'an employer can see your profile' : 'you can see workers or post jobs' }}. Only Obreros staff and the staff of your own city and barangay can open these files, and every time they do, it is recorded. {{ $isWorker ? 'Employers never do.' : 'Workers never do.' }}</p>
<div class="notice small"><strong>No scanner?</strong> <span lang="hil">Wala scanner?</span> A clear phone photo is fine. Lay the paper flat near a window, fit all four corners, and don't use flash. Photos are shrunk on your phone before sending.</div>

@php($types = array_merge($required, $isWorker ? ($needsLicense ? ['license', 'work_photo'] : ['work_photo']) : []))
<div class="stack">
@foreach($types as $type)
  @php($docs = $documents->get($type, collect()))
  @php($label = \App\Models\Document::LABELS[$type])
  <div class="card {{ $docs->contains('status', 'returned') ? 'accent' : '' }}">
    <div class="row spread">
      <h3 style="margin:0"><x-bi :en="$label[0]" :hil="$label[1]"/></h3>
      @if(in_array($type, $required, true))<span class="badge">Required</span>
      @elseif($type === 'license')<span class="badge warn">Needed for your work</span>
      @else<span class="badge">Optional</span>@endif
    </div>
    @if($type === 'valid_id')<p class="small muted">PhilSys, UMID, driver's license or voter's ID.</p>@endif
    @if($type === 'clearance')<p class="small muted">Issued in the last 6 months.</p>@endif
    @if($type === 'license')<p class="small muted">TESDA NC II, PRC license, or LTO professional driver's license. No license yet? You can still work as a helper. Drivers need a valid LTO license before any driving job.</p>@endif
    @if($type === 'work_photo')<p class="small muted">Workers with photos of their work get contacted about three times more often. Up to 6.</p>@endif

    @foreach($docs as $doc)
      <div class="paper" style="margin:10px 0">
        @if(str_starts_with($doc->mime, 'image/'))<img class="thumb" src="{{ route('papers.show', $doc) }}" alt="{{ $doc->label() }}">@else<div class="thumb"></div>@endif
        <div>
          @if($doc->status === 'cleared')<span class="badge good">Cleared</span><br><span class="small">{{ $doc->approvedBy() }}</span>
          @elseif($doc->status === 'returned')<span class="badge bad">Needs a new photo</span><br><span class="small"><strong>Why:</strong> {{ $doc->reason }}</span>
          @else<span class="badge warn">Waiting to be checked</span>@endif
          @if($doc->license_number)<br><span class="small">No. {{ $doc->license_number }} · valid until {{ $doc->valid_until?->format('M Y') }}</span>@endif
        </div>
      </div>
    @endforeach

    @if($type === 'work_photo' || $docs->isEmpty() || $docs->contains('status', 'returned'))
      <form method="post" action="{{ route('papers.store') }}" enctype="multipart/form-data" style="margin-top:10px">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        @if($type === 'license')
          <div class="grid cols-2">
            <div class="field"><label for="license_number">Certificate or license no.</label><input id="license_number" type="text" name="license_number" required></div>
            <div class="field"><label for="valid_until">Valid until</label><input id="valid_until" type="date" name="valid_until" required></div>
          </div>
        @endif
        <label for="file-{{ $type }}">{{ $docs->isEmpty() ? 'Take a photo or choose a file' : 'Send a new photo' }}</label>
        <input id="file-{{ $type }}" type="file" name="file" accept="image/*,application/pdf" capture="environment" data-shrink required>
        <span class="small muted" data-size></span>
        <button class="btn small" type="submit" style="margin-top:8px">Upload</button>
      </form>
    @endif
  </div>
@endforeach
</div>
<x-field-error name="file"/>

@if(in_array($profile->status, ['draft', 'rejected'], true))
  <form method="post" action="{{ route('papers.submit') }}" style="margin-top:20px">@csrf
    <button class="btn primary block" type="submit">Send for verification</button></form>
@endif
<p class="small muted" style="margin-top:12px">Registration is free. Obreros will never ask a worker for payment.</p>
@endsection
