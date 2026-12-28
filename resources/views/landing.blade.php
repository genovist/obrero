@extends('layouts.app')
@section('title', 'Skills first. Diploma optional.')
@section('content')
<section class="hero grid cols-2" style="align-items:center">
  <div>
    <p class="badge clay">Victorias City, Negros Occidental</p>
    <h1>Skills first. Diploma optional.</h1>
    <p class="hil" lang="hil" style="font-size:1.1rem">Ang pangabuhi indi nagasukot sang diploma.</p>
    <p>Obrero is a verified directory of trabahadores in Victorias City. Bring your bio data, barangay clearance and a valid ID. We check them by hand, and employers can find you.</p>
    <div class="row" style="margin-top:20px">
      <a class="btn primary" href="{{ route('signup', ['role' => 'worker']) }}"><span class="btn-col"><x-bi en="I'm looking for work" hil="Nagapangita ako sang obra"/></span></a>
      <a class="btn" href="{{ route('signup', ['role' => 'employer']) }}"><span class="btn-col"><x-bi en="I need to hire" hil="Nagapangita ako sang trabahador"/></span></a>
    </div>
    <p class="small muted" style="margin-top:12px">Free for workers, permanently.</p>
  </div>
  <div class="card accent">
    <div class="grid cols-3" style="text-align:center">
      <div><div class="stat">{{ number_format($verifiedWorkers) }}</div><div class="small">verified workers</div></div>
      <div><div class="stat">{{ $barangays }}</div><div class="small">barangays</div></div>
      <div><div class="stat">{{ number_format($openJobs) }}</div><div class="small">open jobs</div></div>
    </div>
    @if($featured->isNotEmpty())
      <ul class="list" style="margin-top:12px">
        @foreach($featured as $w)
          <li class="row"><div class="avatar" aria-hidden="true">{{ $w->initials() }}</div>
            <div><strong>{{ $w->first_name }} {{ mb_substr($w->last_name, 0, 1) }}.</strong> <span class="badge good">Verified</span><br>
            <span class="small">{{ $w->trades->pluck('name')->join(', ') }} · {{ $w->years_experience }} years · {{ $w->barangay?->label() }} · ₱{{ number_format($w->daily_rate) }}/day</span></div></li>
        @endforeach
      </ul>
    @endif
  </div>
</section>

<section style="margin-top:40px">
  <h2>How it works <span class="hil" lang="hil">Paano ini nagaobra</span></h2>
  <div class="grid cols-3 steps">
    <div class="card"><h3>Register and send papers</h3><p>Bio data, barangay clearance and one valid ID. Photos from your phone are fine.</p></div>
    <div class="card"><h3>We verify by hand</h3><p>A person on our team checks every paper, usually within two working days.</p></div>
    <div class="card"><h3>Get found, or apply</h3><p>Employers contact you through Obrero, and you can apply to posted jobs yourself.</p></div>
  </div>
</section>

<section style="margin-top:40px">
  <h2>Jobs on Obrero <span class="hil" lang="hil">Mga obra sa Obrero</span></h2>
  <div class="grid cols-2">
    @foreach($trades as $key => $group)
      @php([$en, $hil] = \App\Models\Trade::CATEGORIES[$key])
      <div class="card soft"><h3><x-bi :en="$en" :hil="$hil"/></h3>
        <p class="small" style="margin:0">{{ $group->pluck('name')->join(' · ') }}</p></div>
    @endforeach
  </div>
  <p style="margin-top:16px"><a href="{{ route('about') }}#jobs">What each group covers, and common questions</a></p>
</section>
@endsection
