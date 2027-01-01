@extends('layouts.app')
@section('title', 'About and FAQ')
@section('content')
<h1>About Obreros <span class="hil" lang="hil">Parte sa Obreros</span></h1>
<p>Obreros helps workers and employers in Victorias City find each other. Workers send their papers, their barangay, the city or Obreros checks them, and employers can then find and message them.</p>
<p class="hil" lang="hil">Ang Obreros nagabulig sa mga trabahador kag employer sa Victorias City nga magkitaay.</p>

<section id="jobs" style="margin-top:32px">
  <h2>What jobs are on Obreros? <span class="hil" lang="hil">Ano ang mga obra sa Obreros?</span></h2>
  <p>People sometimes sort jobs by "collar" color, like blue-collar for hands-on work and pink-collar for care and service work. Obreros uses plain names instead. Here is each group and the colors it covers. Blue-collar, pink-collar and no-collar jobs (freelance and odd jobs) are open now, and the groups marked "Coming soon" will open later.</p>
  @include('partials.job-groups')
</section>

<section id="faq" style="margin-top:40px">
  <h2>Common questions <span class="hil" lang="hil">Mga masami nga pamangkot</span></h2>
  @foreach([
    ['Where do I find these jobs?', 'Diin ko makita ang mga obra?',
      'Register as a worker, then open Jobs. Under "Kind of work", choose a whole group or one job. Your home screen also shows jobs that match the work on your profile.'],
    ['How do I choose my kind of work?', 'Paano ako mapili sang akon obra?',
      'Open Me, tap a group to see its jobs, and choose up to 4. They can come from different groups.'],
    ['What does "Coming soon" mean?', 'Ano ang buot silingon sang "Coming soon"?',
      'We are starting with blue-collar, pink-collar and no-collar jobs. The other groups are not open yet, so workers can\'t choose them and employers can\'t post jobs in them for now.'],
    ['How do I hire someone?', 'Paano ako makakuha sang trabahador?',
      'Register as an employer and send your papers. Once your barangay, the city or Obreros approves your account, you can post a job or message a worker under Find workers.'],
    ['Is it free?', 'Libre bala?',
      'Yes. Workers never pay. Posting jobs is also free for employers during the pilot.'],
    ['What papers do I need as a worker?', 'Ano nga mga papeles ang kinahanglan?',
      'Your bio data, a barangay clearance from the last 6 months, and one valid ID. Clear phone photos are fine. Some jobs also need a license or certificate: '.$trades->only(\App\Models\Trade::OPEN_CATEGORIES)->flatten()->filter->needsLicense()->pluck('name')->join(', ', ' and ').'.'],
    ['I don\'t have a mobile phone. Can I still join?', 'Wala ako cellphone. Pwede pa gihapon ako?',
      'Yes. Sign up with a username and password; the mobile number is optional. You can add a relative\'s number so our staff can reach you, and employers can message you inside Obreros. Write down the recovery code we show you, in case you forget your password.'],
    ['I forgot my password.', 'Nalipatan ko ang akon password.',
      'Tap "Forgot your password?" on the login page and type the recovery code you wrote down. Lost that too? Bring a valid ID to Obreros staff and they will give you a temporary password.'],
    ['Do I need a diploma?', 'Kinahanglan bala ang diploma?',
      'Obreros does not ask for one. An employer may still ask about your training or experience.'],
    ['Who can see my ID and phone number?', 'Sin-o ang makakita sang akon ID kag numero?',
      'Only Obreros staff and the staff of your own city and barangay can open your ID and papers, and every time they do, it is recorded. Employers see your number only if you share it.'],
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
