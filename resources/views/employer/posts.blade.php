@extends('layouts.app')
@section('title', 'My jobs')
@section('content')
<div class="row spread"><h1>My jobs</h1><a class="btn primary" href="{{ route('posts.create') }}">Post a job</a></div>
<table class="table card">
  <thead><tr><th>Job</th><th>Kind of work</th><th>Rate</th><th>Applied</th><th>Status</th></tr></thead>
  <tbody>
  @forelse($posts as $p)
    <tr><td><a href="{{ route('posts.show', $p) }}">{{ $p->title }}</a><br><span class="small muted">{{ $p->barangay->label() }} · {{ $p->created_at->format('j M') }}</span></td>
      <td>{{ $p->trade->name }}</td><td>₱{{ number_format($p->daily_rate) }}</td><td>{{ $p->applications_count }}</td>
      <td><span class="badge {{ $p->status === 'open' ? 'good' : '' }}">{{ ucfirst($p->status) }}</span></td></tr>
  @empty
    <tr><td colspan="5" class="muted">No jobs yet. Posting is free.</td></tr>
  @endforelse
  </tbody>
</table>
@endsection
