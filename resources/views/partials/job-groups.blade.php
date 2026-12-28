{{-- The job groups with the collar colors each covers. Needs $trades (Trade::grouped()). --}}
<div class="grid cols-3">
  @foreach($trades as $key => $group)
    @php([$en, $hil, $collars] = \App\Models\Trade::CATEGORIES[$key])
    <div class="card soft"><h3><x-bi :en="$en" :hil="$hil"/></h3>
      <p style="margin-bottom:8px">@foreach($collars as $c)<span class="collar {{ strtolower($c) }}">{{ $c }}-collar</span>@endforeach</p>
      <p class="small" style="margin:0">{{ $group->pluck('name')->join(' · ') }}</p></div>
  @endforeach
</div>
