@extends('layouts.app')
@section('title', 'Post a job')
@section('wrap', 'narrow')
@section('content')
<h1>Post a job</h1>
<p>Workers in the trade you pick see it on their home screen. Posting is free.</p>
@if($profile?->status !== 'verified')<div class="notice warn">You can post jobs once your papers are verified. <a href="{{ route('papers.index') }}">Check your papers</a></div>@endif
<form method="post" action="{{ route('posts.store') }}" class="card">
  @csrf
  <div class="field"><label for="title">Job title</label>
    <input id="title" type="text" name="title" value="{{ old('title') }}" placeholder="Roof framing, 2-storey house" required><x-field-error name="title"/></div>
  <div class="field"><label for="trade_id">Trade needed</label>
    <select id="trade_id" name="trade_id" required><option value="">Choose...</option>
      @foreach($trades as $t)<option value="{{ $t->id }}" @selected(old('trade_id') == $t->id)>{{ $t->name }} ({{ $supply[$t->id] ?? 0 }} verified)</option>@endforeach
    </select><x-field-error name="trade_id"/></div>
  <div class="grid cols-2">
    <div class="field"><label for="workers_needed">Workers needed</label>
      <input id="workers_needed" type="number" name="workers_needed" min="1" max="200" value="{{ old('workers_needed', 1) }}" required></div>
    <div class="field"><label for="daily_rate">Rate per day (₱)</label>
      <input id="daily_rate" type="number" name="daily_rate" min="100" max="10000" value="{{ old('daily_rate') }}" required><x-field-error name="daily_rate"/></div>
  </div>
  <div class="field"><label for="barangay_id">Where</label>
    <select id="barangay_id" name="barangay_id" required>
      @foreach($barangays as $b)<option value="{{ $b->id }}" @selected(old('barangay_id', $profile?->barangay_id) == $b->id)>{{ $b->label() }}</option>@endforeach
    </select></div>
  <div class="field"><label for="details">Details</label>
    <textarea id="details" name="details" required placeholder="What needs doing, start date, how many days, tools and materials, meals.">{{ old('details') }}</textarea><x-field-error name="details"/></div>
  <button class="btn primary block" type="submit">Publish job</button>
  <p class="small muted" style="margin-top:12px">Boosting a post (top of the board for 7 days) will be offered after the pilot. During the pilot, everything is free.</p>
</form>
@endsection
