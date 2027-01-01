@extends('layouts.app')
@section('title', $city->name.' staff')
@section('content')
@php($me = auth()->user())
@if($me->staff_role === 'super_admin')<p><a href="{{ route('admin.cities') }}">← Cities</a></p>@endif
<h1>{{ $city->name }} staff</h1>
<p>These people approve workers and employers. City staff see everyone in {{ $city->name }}. Barangay staff see only their own barangay.</p>
@unless($canSend)<div class="notice warn"><strong>Email is not set up yet.</strong> Invitations can't be sent until this site has an email account.</div>@endunless

<table class="table card">
  <thead><tr><th>Name</th><th>Role</th><th>Status</th><th></th></tr></thead>
  <tbody>
  @foreach($staff as $s)
    <tr><td><strong>{{ $s->name }}</strong><br><span class="small muted">{{ $s->position }} · {{ $s->email }}</span></td>
      <td>{{ \App\Models\User::LGU_ROLES[$s->staff_role] ?? $s->staff_role }}@if($s->barangay)<br><span class="small muted">{{ $s->barangay->label() }}</span>@endif</td>
      <td><span class="badge {{ $s->status === 'active' ? 'good' : 'bad' }}">{{ $s->status === 'active' ? 'Active' : 'Switched off' }}</span></td>
      <td>@if($me->manages($s))<div class="row">
        @if($s->status === 'active')<form method="post" action="{{ route('admin.team.password', $s) }}">@csrf<button class="btn small" type="submit">Email a new password link</button></form>@endif
        <form method="post" action="{{ route('admin.team.status', $s) }}">@csrf<button class="btn small {{ $s->status === 'active' ? 'danger' : '' }}" name="status" value="{{ $s->status === 'active' ? 'suspended' : 'active' }}" type="submit">{{ $s->status === 'active' ? 'Switch off' : 'Switch on' }}</button></form></div>@endif</td></tr>
  @endforeach
  @foreach($invitations as $i)
    <tr><td><strong>{{ $i->name }}</strong><br><span class="small muted">{{ $i->position }} · {{ $i->email }}</span></td>
      <td>{{ \App\Models\User::LGU_ROLES[$i->staff_role] }}@if($i->barangay)<br><span class="small muted">{{ $i->barangay->label() }}</span>@endif</td>
      <td><span class="badge warn">{{ $i->expires_at->isPast() ? 'Link expired' : 'Invited' }}</span><br><span class="small muted">{{ $i->created_at->timezone('Asia/Manila')->format('j M, g:i A') }}</span></td>
      <td>@if(in_array($i->staff_role, $roles, true))<div class="row">
        <form method="post" action="{{ route('admin.invitations.resend', $i) }}">@csrf<button class="btn small" type="submit">Send again</button></form>
        <form method="post" action="{{ route('admin.invitations.cancel', $i) }}">@csrf<button class="btn small danger" type="submit">Cancel</button></form></div>@endif</td></tr>
  @endforeach
  @if($staff->isEmpty() && $invitations->isEmpty())<tr><td colspan="4" class="muted">Nobody yet. Invite the first person below.</td></tr>@endif
  </tbody>
</table>

<form method="post" action="{{ route('admin.team.invite', $city) }}" class="card" style="margin-top:20px">
  @csrf
  <h2>Invite someone</h2>
  <p class="small">They get an email with a link to activate their account. The link works once, for 7 days.</p>
  <div class="grid cols-2">
    <div class="field"><label for="name">Full name</label><input id="name" type="text" name="name" maxlength="100" value="{{ old('name') }}" required><x-field-error name="name"/></div>
    <div class="field"><label for="position">Position</label><input id="position" type="text" name="position" maxlength="80" value="{{ old('position') }}" placeholder="Barangay Secretary" required><x-field-error name="position"/></div>
  </div>
  <p class="small muted" style="margin-top:-8px">Workers and employers see this name and position beside the papers this person approves.</p>
  <div class="field"><label for="email">Government email</label><input id="email" type="email" name="email" maxlength="120" value="{{ old('email') }}" placeholder="name@victoriascity.gov.ph" required><x-field-error name="email"/></div>
  <div class="grid cols-2">
    <div class="field"><label for="staff_role">What they can do</label>
      <select id="staff_role" name="staff_role" required>@foreach($roles as $r)<option value="{{ $r }}" @selected(old('staff_role') === $r)>{{ \App\Models\User::LGU_ROLES[$r] }}</option>@endforeach</select><x-field-error name="staff_role"/></div>
    <div class="field"><label for="barangay_id">Barangay (barangay staff only)</label>
      <select id="barangay_id" name="barangay_id"><option value="">Choose...</option>@foreach($city->barangays as $b)<option value="{{ $b->id }}" @selected(old('barangay_id') == $b->id)>{{ $b->label() }}</option>@endforeach</select><x-field-error name="barangay_id"/></div>
  </div>
  <button class="btn primary" type="submit">Send invitation</button>
</form>
@endsection
