@extends('layouts.app')
@section('title', 'Messages')
@section('wrap', 'narrow')
@section('content')
@php($me = auth()->user())
<p><a href="{{ route('messages.index') }}">← Messages</a></p>
<h1>{{ $other->isEmployer() ? $other->employerProfile?->displayName() : $other->publicName() }}</h1>
@if($conversation->number_shared)
  <p class="small">Mobile: <strong>{{ $me->isEmployer() ? $other->prettyPhone() : $me->prettyPhone() }}</strong> (shared by the worker)</p>
@endif
<div class="card bubbles" style="margin:12px 0">
  @foreach($conversation->messages as $m)
    <div class="bubble {{ $m->sender_id === $me->id ? 'mine' : '' }}">
      <div style="white-space:pre-line">{{ $m->body }}</div>
      <div class="meta">{{ $m->created_at->timezone('Asia/Manila')->format('j M, g:i A') }}</div>
    </div>
    @if($m->scam_warning && $me->isWorker() && $m->sender_id !== $me->id)
      <div class="notice bad" role="alert"><strong>This looks like a scam. Do not send money.</strong> No real employer asks a worker to pay for a job. Charging a fee is illegal recruitment.
        <span class="hil" lang="hil">Wala sang matuod nga employer nga magpabayad sa imo para sa obra.</span>
        <a class="btn small danger" href="{{ route('reports.create', $other) }}" style="margin-top:8px">Report</a></div>
    @endif
  @endforeach
</div>
@if($me->isWorker() && ! $conversation->number_shared)
  <form method="post" action="{{ route('messages.share', $conversation) }}" class="notice small">@csrf
    Only share your number if you're comfortable. You can keep talking here. <button class="btn small" type="submit">Share my number</button></form>
@endif
<form method="post" action="{{ route('messages.store', $conversation) }}" class="card">
  @csrf
  <label for="body">Write a message</label>
  <textarea id="body" name="body" required style="min-height:80px"></textarea><x-field-error name="body"/>
  <button class="btn primary" type="submit" style="margin-top:8px">Send</button>
</form>
<p class="small muted" style="margin-top:12px">Once you agree on the work, write down the dates and pay. Meet first in a public place or at the barangay hall. <a href="{{ route('reports.create', $other) }}">Report a problem privately</a></p>
@endsection
