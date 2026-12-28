@extends('layouts.app')
@section('title', 'About and FAQ')
@section('content')
<h1>About Obrero <span class="hil" lang="hil">Parte sa Obrero</span></h1>
<p>Obrero helps workers and employers in Victorias City find each other. Workers send their papers, a person on our team checks them, and employers can then find and message them.</p>
<p class="hil" lang="hil">Ang Obrero nagabulig sa mga trabahador kag employer sa Victorias City nga magkitaay.</p>

<section id="jobs" style="margin-top:32px">
  <h2>What jobs are on Obrero? <span class="hil" lang="hil">Ano ang mga obra sa Obrero?</span></h2>
  <p>People sometimes sort jobs by "collar" color, like blue-collar for hands-on work and white-collar for office work. Obrero uses plain names instead. Here is each group and the colors it covers.</p>
  <div class="grid cols-2">
    @foreach($trades as $key => $group)
      @php([$en, $hil, $collars] = \App\Models\Trade::CATEGORIES[$key])
      <div class="card soft"><h3><x-bi :en="$en" :hil="$hil"/></h3>
        <p style="margin-bottom:8px">@foreach($collars as $c)<span class="collar {{ strtolower($c) }}">{{ $c }}-collar</span>@endforeach</p>
        <p class="small" style="margin:0">{{ $group->pluck('name')->join(' · ') }}</p></div>
    @endforeach
  </div>
</section>

<section id="faq" style="margin-top:40px">
  <h2>Common questions <span class="hil" lang="hil">Mga masami nga pamangkot</span></h2>
  @foreach([
    ['Where do I find these jobs?', 'Diin ko makita ang mga obra?',
      'Register as a worker, then open Jobs. Under "Kind of work", choose a whole group or one job. Your home screen also shows jobs that match the work on your profile.'],
    ['How do I choose my kind of work?', 'Paano ako mapili sang akon obra?',
      'Open Me, tap a group to see its jobs, and choose up to 4. They can come from different groups.'],
    ['How do I hire someone?', 'Paano ako makakuha sang trabahador?',
      'Register as an employer and send your papers. Once you are verified, you can post a job or message a worker under Find workers.'],
    ['Is it free?', 'Libre bala?',
      'Yes. Workers never pay. Posting jobs is also free for employers during the pilot.'],
    ['What papers do I need as a worker?', 'Ano nga mga papeles ang kinahanglan?',
      'Your bio data, a barangay clearance from the last 6 months, and one valid ID. Clear phone photos are fine. Some jobs also need a license or certificate: '.$trades->flatten()->filter->needsLicense()->pluck('name')->join(', ', ' and ').'.'],
    ['Do I need a diploma?', 'Kinahanglan bala ang diploma?',
      'Obrero does not ask for one. An employer may still ask about your training or experience.'],
    ['Who can see my ID and phone number?', 'Sin-o ang makakita sang akon ID kag numero?',
      'Only Obrero staff can open your ID and papers, and every time they do, it is recorded. Employers see your number only if you share it.'],
    ['Why are nurses, school teachers and security guards not listed?', 'Ngaa wala sang nurse, maestra kag guwardiya?',
      'These jobs need a government license, and we are not ready to check those licenses for every applicant yet.'],
  ] as [$q, $qHil, $a])
    <details class="group">
      <summary><span class="btn-col"><x-bi :en="$q" :hil="$qHil"/></span></summary>
      <p>{{ $a }}</p>
    </details>
  @endforeach
  <p style="margin-top:16px">Worried about a scam or unpaid work? See the <a href="{{ route('safety') }}">Safety center</a>.</p>
</section>
@endsection
