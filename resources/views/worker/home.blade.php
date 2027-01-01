@extends('layouts.app')
@section('title', 'Home')
@section('content')
<div class="side">
  <aside class="stack">
    <div class="card">
      <div class="row"><div class="avatar" aria-hidden="true">{{ $profile->initials() }}</div>
        <div><strong>Hi, {{ $profile->first_name }}</strong><br>
          @if($profile->status === 'verified')<span class="badge good">✓ Verified</span>
          @elseif($profile->status === 'pending')<span class="badge warn">Being checked</span>
          @elseif($profile->status === 'needs_fix')<span class="badge bad">A paper needs fixing</span>
          @elseif($profile->status === 'rejected')<span class="badge bad">Not verified</span>
          @else<span class="badge">Papers not sent</span>@endif
        </div></div>
      <p class="small" style="margin-top:10px">{{ $profile->trades->pluck('name')->join(', ') }} · {{ $profile->years_experience }} years · ₱{{ number_format($profile->daily_rate) }}/day<br>{{ $profile->barangay?->label() }}</p>
      <form method="post" action="{{ route('profile.visibility') }}">
        @csrf
        <input type="hidden" name="hidden" value="{{ $profile->hidden ? 1 : 0 }}">
        <label class="check"><input type="checkbox" name="available" value="1" @checked($profile->available) onchange="this.form.submit()">
          <span><x-bi en="Available for work" hil="Pwede mag-obra"/></span></label>
        <noscript><button class="btn small" type="submit">Save</button></noscript>
      </form>
      <a class="btn small" href="{{ route('profile.edit') }}">Edit profile</a>
    </div>
    <div class="card soft small">
      <strong>Never pay to get a job.</strong>
      <span class="hil" lang="hil">Indi gid magbayad para makakuha sang obra.</span>
      Asking a worker for a fee is illegal recruitment. <a href="{{ route('safety') }}">Safety tips</a>
    </div>
  </aside>

  <section>
    @if($profile->status === 'draft')
      <div class="notice warn"><strong>Send your papers to get verified.</strong> You can't apply, and employers can't find you, until your barangay, the city or Obreros checks them.
        <a class="btn primary small" href="{{ route('papers.index') }}" style="margin-left:8px">Send papers</a></div>
    @elseif($profile->status === 'pending')
      <div class="notice"><strong>Your papers are being checked.</strong> <span class="hil" lang="hil">Ginasusi pa ang imo mga papeles.</span>
        Sent {{ $profile->submitted_at?->timezone('Asia/Manila')->format('j M, g:i A') }}. Usually done within two working days. You can look at jobs now. Once you're approved, you can apply and employers can find you.</div>
    @elseif($profile->status === 'needs_fix')
      <div class="notice bad"><strong>One paper needs a new photo.</strong> Everything else is fine. <a href="{{ route('papers.index') }}">See which one</a></div>
    @elseif($profile->status === 'rejected')
      <div class="notice bad"><strong>We couldn't verify your account.</strong> Reason: {{ $profile->rejection_reason }}. You can <a href="{{ route('papers.index') }}">send new papers</a>.</div>
    @elseif($profile->hidden)
      <div class="notice warn">Your profile is hidden. Employers can't find you. Turn it back on in <a href="{{ route('profile.edit') }}">Me</a>.</div>
    @endif

    @if($approved = ($papers->get('clearance')?->approvedBy()))
      <div class="notice good small"><strong><x-bi en="Barangay clearance" hil="Barangay clearance"/>:</strong> {{ $approved }}.</div>
    @endif

    <h2>Jobs near you <span class="hil" lang="hil">Mga obra sa imo lugar</span></h2>
    <div class="stack">
      @forelse($jobs as $job)
        @include('jobs._card')
      @empty
        <div class="card soft"><p><strong>No jobs for your kind of work right now.</strong> New jobs are posted most days. We'll send you an SMS when an employer messages you.</p>
          <a href="{{ route('jobs.index') }}">See all jobs</a></div>
      @endforelse
    </div>
    @if($jobs->isNotEmpty())<p style="margin-top:16px"><a href="{{ route('jobs.index') }}">See all jobs</a></p>@endif
  </section>
</div>
@endsection
