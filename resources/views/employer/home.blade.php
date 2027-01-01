@extends('layouts.app')
@section('title', 'Home')
@section('content')
<h1>Hi, {{ $profile->first_name }}</h1>
@if($profile->status === 'draft')
  <div class="notice warn"><strong>Send your papers to get verified.</strong> You can see workers and post jobs once your barangay, the city or Obreros approves your account.
    <a class="btn primary small" href="{{ route('papers.index') }}" style="margin-left:8px">Send papers</a></div>
@elseif($profile->status === 'pending')
  <div class="notice"><strong><x-bi en="Your account is waiting for approval." hil="Ginahulat pa ang aprobar sang imo account."/></strong> Your barangay, the city or Obreros checks your papers, usually within two working days. After that you can see workers and post jobs.</div>
@elseif($profile->status === 'needs_fix')
  <div class="notice bad">One of your papers needs a new photo. <a href="{{ route('papers.index') }}">See which one</a></div>
@elseif($profile->status === 'rejected')
  <div class="notice bad">We couldn't verify your account. Reason: {{ $profile->rejection_reason }}. You can <a href="{{ route('papers.index') }}">send new papers</a>.</div>
@else
  <p class="small"><span class="badge good">✓ Approved</span> by {{ $profile->verifier?->approverName() ?? 'Obreros staff' }}@if($profile->verified_at) on {{ $profile->verified_at->timezone('Asia/Manila')->format('j M Y') }}@endif</p>
@endif
@if($profile->status === 'verified')
<div class="grid cols-2">
  <a class="card accent" href="{{ route('workers.index') }}" style="text-decoration:none;color:inherit"><h2>Find workers</h2><p>Search verified carpenters, masons, electricians, farm labor and more in Victorias.</p></a>
  <a class="card" href="{{ route('posts.create') }}" style="text-decoration:none;color:inherit"><h2>Post a job</h2><p>Free. Workers who do that kind of work see it on their home screen.</p></a>
</div>
@endif
<h2 style="margin-top:28px">Your recent jobs</h2>
<ul class="list card">
  @forelse($posts as $p)
    <li class="row spread"><a href="{{ route('posts.show', $p) }}">{{ $p->title }}</a>
      <span class="small">{{ $p->applications_count }} applied · <span class="badge {{ $p->status === 'open' ? 'good' : '' }}">{{ ucfirst($p->status) }}</span></span></li>
  @empty
    <li class="muted">No jobs posted yet.</li>
  @endforelse
</ul>
@endsection
