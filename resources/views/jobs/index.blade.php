@extends('layouts.app')
@section('title', 'Jobs')
@section('content')
<h1>Jobs in Victorias <span class="hil" lang="hil">Mga obra sa Victorias</span></h1>
<form method="get" class="row" style="margin-bottom:16px">
  <label for="trade" style="margin:0"><x-bi en="Kind of work" hil="Klase sang obra"/></label>
  <select id="trade" name="trade" style="max-width:240px"><option value="">All kinds of work</option>
    <x-trade-options :groups="$trades" :selected="request('trade')" any/></select>
  <label for="barangay" style="margin:0">Barangay</label>
  <select id="barangay" name="barangay" style="max-width:240px"><option value="">All barangays</option>
    @foreach($barangays as $b)<option value="{{ $b->id }}" @selected(request('barangay') == $b->id)>{{ $b->label() }}</option>@endforeach</select>
  <button class="btn small" type="submit">Show</button>
</form>
<div class="stack">
  @forelse($jobs as $job)
    @include('jobs._card')
  @empty
    <div class="card soft"><p><strong>No jobs match right now.</strong> New jobs are posted most days.</p></div>
  @endforelse
</div>
{{ $jobs->links('partials.pager') }}
@endsection
