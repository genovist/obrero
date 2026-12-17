@extends('layouts.app')
@section('title', $job->title)
@section('content')
<p><a href="{{ route('posts.index') }}">← My jobs</a></p>
<div class="row spread">
  <div><h1 style="margin:0">{{ $job->title }}</h1>
    <p class="muted">{{ $job->trade->name }} · ₱{{ number_format($job->daily_rate) }}/day · {{ $job->barangay->label() }} · posted {{ $job->created_at->diffForHumans() }}</p></div>
  @if($job->status === 'open')
    <form method="post" action="{{ route('posts.close', $job) }}">@csrf<button class="btn small" type="submit">Close job</button></form>
  @else<span class="badge">Closed</span>@endif
</div>
<div class="grid cols-3" style="margin:16px 0">
  <div class="card soft"><div class="stat">{{ $applications->flatten()->count() }}</div>applied</div>
  <div class="card soft"><div class="stat">{{ $applications->get('agreed', collect())->count() }}</div>agreed</div>
  <div class="card soft"><div class="stat">{{ max(0, $job->workers_needed - $applications->get('agreed', collect())->count()) }}</div>still needed</div>
</div>
<nav class="tabs" aria-label="Applicants">
  @foreach(['new' => 'New', 'shortlisted' => 'Shortlisted', 'agreed' => 'Agreed', 'declined' => 'Declined'] as $key => $label)
    <a href="?stage={{ $key }}" @class(['on' => $stage === $key])>{{ $label }} ({{ $applications->get($key, collect())->count() }})</a>
  @endforeach
</nav>
<ul class="list card">
  @forelse($applications->get($stage, collect()) as $a)
    @php($w = $a->worker->workerProfile)
    <li class="row spread">
      <div class="row"><div class="avatar" aria-hidden="true">{{ $w?->initials() }}</div>
        <div><a href="{{ route('workers.show', $a->worker_id) }}"><strong>{{ $a->worker->publicName() }}</strong></a>
          @if($w?->status === 'verified')<span class="badge good">Verified</span>@else<span class="badge warn">Not verified yet</span>@endif<br>
          <span class="small">{{ $w?->years_experience }} years · ₱{{ number_format($w?->daily_rate ?? 0) }}/day · {{ $w?->barangay?->label() }}</span></div></div>
      <form method="post" action="{{ route('applications.stage', $a) }}" class="row">
        @csrf
        @if($stage !== 'shortlisted')<button class="btn small" name="stage" value="shortlisted">Shortlist</button>@endif
        @if($stage !== 'agreed')<button class="btn small good" name="stage" value="agreed">Agreed</button>@endif
        @if($stage !== 'declined')<button class="btn small danger" name="stage" value="declined">Decline</button>@endif
      </form>
    </li>
  @empty
    <li class="muted">Nobody here yet.</li>
  @endforelse
</ul>
<p class="small muted">Declined workers get a polite SMS so they aren't left waiting. When all {{ $job->workers_needed }} are agreed, the job closes on its own.</p>
@endsection
