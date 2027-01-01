@extends('layouts.app')
@section('title', $job->title)
@section('wrap', 'narrow')
@section('content')
<p><a href="{{ route('jobs.index') }}">← Jobs</a></p>
<article class="card">
  <span class="badge">{{ $job->trade->name }}</span> @if($job->isBoosted())<span class="badge blue">Priority employer</span>@endif
  <h1 style="margin-top:10px">{{ $job->title }}</h1>
  <p class="price">₱{{ number_format($job->daily_rate) }}<span class="small muted">/day</span></p>
  <table class="table">
    <tr><th scope="row">Where</th><td>{{ $job->barangay->place() }}</td></tr>
    <tr><th scope="row">Needed</th><td>{{ $job->workers_needed }} {{ \Illuminate\Support\Str::plural('worker', $job->workers_needed) }}</td></tr>
    <tr><th scope="row">Employer</th><td>{{ $job->employer->employerProfile?->displayName() }} <span class="badge good">Verified</span></td></tr>
    <tr><th scope="row">Posted</th><td>{{ $job->created_at->diffForHumans() }}</td></tr>
  </table>
  <p style="margin-top:14px;white-space:pre-line">{{ $job->details }}</p>
  @if($job->trade->license_rule === 'block')
    <div class="notice warn">This job needs a valid LTO professional driver's license on file.</div>
  @elseif($job->trade->license_rule === 'warn')
    <div class="notice warn">This work needs a license or certificate. Without one, you can apply as a helper.</div>
  @endif
  @if($application)
    <p><span class="badge good">You applied</span> Stage: {{ ucfirst($application->stage) }}</p>
  @elseif($job->status === 'open' && ! auth()->user()->isVerified())
    @include('jobs._get-verified')
  @elseif($job->takesApplications())
    <form method="post" action="{{ route('jobs.apply', $job) }}">@csrf<button class="btn primary block" type="submit"><span class="btn-col"><x-bi en="Apply" hil="Mag-aplay"/></span></button></form>
  @endif
  <p class="small muted" style="margin-top:12px">Your number stays hidden. The employer sees your profile and can message you here.</p>
  <p class="small"><a href="{{ route('reports.create', $job->employer) }}">Report this job</a></p>
</article>
@endsection
