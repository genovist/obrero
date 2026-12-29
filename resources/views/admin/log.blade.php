@extends('layouts.app')
@section('title', 'ID access log')
@section('content')
<h1>Who opened what</h1>
<p>Every view of an ID or paper is recorded here. This log can't be edited or deleted. Views before 7 AM or after 8 PM are marked unusual.</p>
<table class="table card">
  <thead><tr><th>Opened</th><th>By</th><th>Whose</th><th>Paper</th><th>Reason</th></tr></thead>
  <tbody>
  @forelse($entries as $e)
    <tr @if($e->unusual) style="background:var(--warn-tint)" @endif>
      <td>{{ $e->created_at->timezone('Asia/Manila')->format('j M, g:i A') }}</td>
      <td>{{ $e->viewer->username ?? $e->viewer->prettyPhone() }} ({{ $e->viewer->staff_role }})</td>
      <td>{{ $e->subject->publicName() }}</td>
      <td>{{ $e->document?->label() }}</td>
      <td>{{ $e->reason }}@if($e->unusual) <span class="badge warn">Unusual</span>@endif</td>
    </tr>
  @empty
    <tr><td colspan="5" class="muted">No views yet.</td></tr>
  @endforelse
  </tbody>
</table>
{{ $entries->links('partials.pager') }}
@endsection
