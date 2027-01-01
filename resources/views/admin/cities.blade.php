@extends('layouts.app')
@section('title', 'Cities')
@section('content')
<h1>Cities</h1>
<p>Each city has its own staff. Add a city, then invite its city admin. The city admin invites the LGU and barangay staff who approve workers and employers there.</p>
<table class="table card">
  <thead><tr><th>City</th><th>Barangays</th><th>Active staff</th><th></th></tr></thead>
  <tbody>
  @foreach($cities as $c)
    <tr><td><strong>{{ $c->name }}</strong><br><span class="small muted">{{ $c->province }}</span></td>
      <td>{{ $c->barangays_count }}</td><td>{{ $c->staff_count }}</td>
      <td><a class="btn small" href="{{ route('admin.team', $c) }}">Staff</a></td></tr>
  @endforeach
  </tbody>
</table>
<details class="card soft" style="margin-top:20px" @if($errors->any()) open @endif>
  <summary><strong>Add a city</strong></summary>
  <form method="post" action="{{ route('admin.cities.store') }}" style="margin-top:14px">
    @csrf
    <div class="grid cols-2">
      <div class="field"><label for="name">City or municipality</label><input id="name" type="text" name="name" maxlength="80" value="{{ old('name') }}" placeholder="Silay City" required><x-field-error name="name"/></div>
      <div class="field"><label for="province">Province</label><input id="province" type="text" name="province" maxlength="80" value="{{ old('province', 'Negros Occidental') }}" required><x-field-error name="province"/></div>
    </div>
    <div class="field"><label for="barangays">Barangays, one per line</label><textarea id="barangays" name="barangays" required>{{ old('barangays') }}</textarea><x-field-error name="barangays"/></div>
    <p class="small muted">People can choose these barangays as soon as you save.</p>
    <button class="btn primary" type="submit">Add city</button>
  </form>
</details>
@endsection
