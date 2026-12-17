@extends('layouts.app')
@section('title', 'Messages')
@section('wrap', 'narrow')
@section('content')
<h1>Messages <span class="hil" lang="hil">Mga mensahe</span></h1>
<ul class="list card">
  @forelse($conversations as $c)
    @php($other = $c->otherParty(auth()->user()))
    @php($last = $c->messages->last())
    @php($unread = $c->messages->where('sender_id', '!=', auth()->id())->whereNull('read_at')->count())
    <li><a href="{{ route('messages.show', $c) }}" class="row spread" style="text-decoration:none;color:inherit">
      <span><strong>{{ $other->isEmployer() ? $other->employerProfile?->displayName() : $other->publicName() }}</strong><br>
        <span class="small muted">{{ \Illuminate\Support\Str::limit($last?->body, 70) }}</span></span>
      <span class="small">@if($unread)<span class="badge clay">{{ $unread }} new</span>@endif {{ $c->last_message_at?->diffForHumans() }}</span></a></li>
  @empty
    <li class="muted">No messages yet.</li>
  @endforelse
</ul>
@endsection
