@extends('layouts.app')
@section('title', 'Verification queue')
@section('content')
<h1>Verification queue</h1>
@if(auth()->user()->isLguStaff())<p>Workers and employers from {{ auth()->user()->barangay?->label() ?? auth()->user()->city?->name }}.</p>@endif
<div class="grid cols-3" style="margin-bottom:16px">
  <div class="card soft"><div class="stat">{{ $counts['workers'] + $counts['employers'] }}</div>waiting for review</div>
  <div class="card soft"><div class="stat">{{ $counts['verified'] }}</div>verified workers</div>
  <div class="card soft"><div class="stat">{{ $counts['needs_fix'] }}</div>returned for re-upload</div>
</div>
<nav class="tabs">
  <a href="?tab=workers" @class(['on' => $tab === 'workers'])>Workers ({{ $counts['workers'] }})</a>
  <a href="?tab=employers" @class(['on' => $tab === 'employers'])>Employers ({{ $counts['employers'] }})</a>
</nav>
<nav class="tabs">
  @foreach(['pending' => 'Waiting', 'needs_fix' => 'Returned', 'verified' => 'Verified', 'rejected' => 'Rejected', 'draft' => 'Not sent yet'] as $key => $label)
    <a href="?tab={{ $tab }}&status={{ $key }}" @class(['on' => $status === $key])>{{ $label }}</a>
  @endforeach
</nav>
<table class="table card">
  <thead><tr><th>Applicant</th><th>Barangay</th><th>Papers</th><th>Waiting</th><th></th></tr></thead>
  <tbody>
  @forelse($profiles as $p)
    <tr>
      <td><strong>{{ $p->fullName() }}</strong>@if(! $p->user->hasPhone()) <span class="badge warn">no mobile</span>@elseif(! $p->user->phoneConfirmed()) <span class="badge warn">number not confirmed</span>@endif<br><span class="small muted">
        @if($tab === 'workers'){{ $p->trades->pluck('name')->join(', ') }} · {{ $p->years_experience }} yrs @else{{ ucfirst($p->kind) }}@if($p->business_name) · {{ $p->business_name }}@endif @endif</span></td>
      <td>{{ $p->barangay?->label() }}</td>
      <td class="small">@foreach($p->user->documents->where('status', '!=', 'deleted')->whereNotIn('type', ['work_photo']) as $d)
        <span class="badge {{ ['cleared' => 'good', 'returned' => 'bad', 'pending' => 'warn'][$d->status] ?? '' }}">{{ $d->label() }}</span> @endforeach</td>
      <td>{{ $p->submitted_at?->diffForHumans(null, true) ?? '—' }}</td>
      <td><a class="btn small" href="{{ route('admin.review', $p->user_id) }}">Review</a></td>
    </tr>
  @empty
    <tr><td colspan="5" class="muted">Nobody here.</td></tr>
  @endforelse
  </tbody>
</table>
{{ $profiles->links('partials.pager') }}
@endsection
