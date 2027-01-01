{{-- One job on the board. Needs $job and $applied (array of job ids). --}}
<article class="card {{ $job->isBoosted() ? 'accent' : 'soft' }}">
  <div class="row spread">
    <div>
      @if($job->isBoosted())<span class="badge blue">Priority employer</span>@endif
      <span class="badge">{{ $job->trade->name }}</span>
    </div>
    <div class="price">₱{{ number_format($job->daily_rate) }}<span class="small muted">/day</span></div>
  </div>
  <h3 style="margin-top:8px"><a href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a></h3>
  <p class="small muted">{{ $job->employer->employerProfile?->displayName() }} · {{ $job->barangay->label() }} · {{ $job->workers_needed }} needed · posted {{ $job->created_at->diffForHumans() }}</p>
  <p>{{ \Illuminate\Support\Str::limit($job->details, 160) }}</p>
  @if(in_array($job->id, $applied, true))
    <span class="badge good">Applied</span>
  @elseif(! auth()->user()->isVerified())
    @include('jobs._get-verified')
  @else
    <form method="post" action="{{ route('jobs.apply', $job) }}">@csrf<button class="btn primary small" type="submit">Apply · Mag-aplay</button></form>
  @endif
</article>
