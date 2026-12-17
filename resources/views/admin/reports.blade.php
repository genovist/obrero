@extends('layouts.app')
@section('title', 'Reports')
@section('content')
<h1>Reports</h1>
<nav class="tabs"><a href="?status=open" @class(['on' => $status === 'open'])>Open</a><a href="?status=closed" @class(['on' => $status === 'closed'])>Closed</a></nav>
<div class="notice small"><strong>Strike policy:</strong> 1, warning by SMS · 2, hidden from search for 30 days · 3, banned. Skip the ladder for charging workers a fee, violence or sexual harassment: suspend at once, then refer to the PNP or DOLE.</div>
<div class="stack">
@forelse($reports as $r)
  <div class="card">
    <div class="row spread"><strong>{{ \App\Models\Report::TYPES[$r->type][0] }}</strong><span class="small muted">{{ $r->created_at->diffForHumans() }}</span></div>
    <p class="small">About <strong>{{ $r->subject->publicName() }}</strong> ({{ $r->subject->role }}, {{ $r->subject->prettyPhone() }}, {{ $r->subject->status }}) · reported by {{ $r->reporter->publicName() }} ({{ $r->reporter->prettyPhone() }})</p>
    @if($r->details)<p style="white-space:pre-line">{{ $r->details }}</p>@endif
    <form method="post" action="{{ route('admin.reports.update', $r) }}" class="stack">
      @csrf
      <label for="note-{{ $r->id }}">Staff note</label>
      <textarea id="note-{{ $r->id }}" name="staff_note" style="min-height:70px">{{ $r->staff_note }}</textarea>
      <div class="row"><button class="btn small" name="status" value="open">Save note</button><button class="btn small good" name="status" value="closed">Close report</button></div>
    </form>
    <form method="post" action="{{ route('admin.users.status', $r->subject) }}" class="row" style="margin-top:10px">
      @csrf
      <span class="small">Account:</span>
      <button class="btn small" name="status" value="active">Active</button>
      <button class="btn small danger" name="status" value="suspended">Suspend</button>
      <button class="btn small danger" name="status" value="banned">Ban</button>
    </form>
  </div>
@empty
  <div class="card soft muted">No {{ $status }} reports.</div>
@endforelse
</div>
{{ $reports->links('partials.pager') }}
@endsection
