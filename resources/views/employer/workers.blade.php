@extends('layouts.app')
@section('title', 'Find workers')
@section('content')
<div class="side">
  <aside>
    <form method="get" class="card stack">
      <h3>Filters</h3>
      <div><label for="trade">Trade</label><select id="trade" name="trade"><option value="">All trades</option>
        @foreach($trades as $t)<option value="{{ $t->id }}" @selected(request('trade') == $t->id)>{{ $t->name }}</option>@endforeach</select></div>
      <div><label for="barangay">Barangay</label><select id="barangay" name="barangay"><option value="">All of Victorias</option>
        @foreach($barangays as $b)<option value="{{ $b->id }}" @selected(request('barangay') == $b->id)>{{ $b->label() }}</option>@endforeach</select></div>
      <div><label for="max_rate">Up to ₱ per day</label><input id="max_rate" type="number" name="max_rate" min="100" value="{{ request('max_rate') }}"></div>
      <label class="check"><input type="checkbox" name="available" value="1" @checked(request('available'))> <span>Available now</span></label>
      <input type="hidden" name="q" value="{{ request('q') }}">
      <button class="btn small" type="submit">Apply filters</button>
    </form>
  </aside>
  <section>
    <form method="get" class="row" style="margin-bottom:12px">
      <label for="q" style="margin:0">Search</label>
      <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder='Search a trade or barangay, like "carpenter Gawahon"' style="flex:1;min-width:200px">
      <button class="btn primary small" type="submit">Search</button>
    </form>
    <p><strong>{{ $workers->total() }} verified {{ \Illuminate\Support\Str::plural('worker', $workers->total()) }}</strong> in Victorias City</p>
    @unless($canContact)<div class="notice warn small">You can browse now. You can message workers once your papers are verified.</div>@endunless
    <div class="stack">
      @forelse($workers as $w)
        <article class="card soft">
          <div class="row spread">
            <div class="row"><div class="avatar" aria-hidden="true">{{ $w->initials() }}</div>
              <div><a href="{{ route('workers.show', $w->user_id) }}"><strong>{{ $w->first_name }} {{ mb_substr($w->last_name, 0, 1) }}.</strong></a> <span class="badge good">✓ Verified</span><br>
                <span class="small">{{ $w->trades->pluck('name')->join(', ') }} · {{ $w->years_experience }} years</span><br>
                <span class="small muted">{{ $w->barangay?->label() }}</span></div></div>
            <div class="price">₱{{ number_format($w->daily_rate) }}<span class="small muted">/day</span></div>
          </div>
          <p class="small" style="margin-top:8px">{{ $w->available ? 'Available now' : 'Busy at the moment' }}@if($w->about) · {{ \Illuminate\Support\Str::limit($w->about, 120) }}@endif</p>
          <a class="btn small" href="{{ route('workers.show', $w->user_id) }}">View and contact</a>
        </article>
      @empty
        <div class="card soft">No verified workers match yet. Try fewer filters.</div>
      @endforelse
    </div>
    {{ $workers->links('partials.pager') }}
  </section>
</div>
@endsection
