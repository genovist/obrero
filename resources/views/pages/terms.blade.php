@extends('layouts.app')
@section('title', 'Terms and conditions')
@section('wrap', 'reading')
@section('content')
<h1>Terms and conditions</h1>
<p class="hil" lang="hil">Mga kondisyon sa paggamit sang Obreros.</p>
<p class="small muted">Version of {{ \Illuminate\Support\Carbon::parse(config('legal.version'))->format('j F Y') }}</p>
<div class="notice warn small">Draft for legal review. Not final.</div>
<nav class="tabs" aria-label="Parts of the terms">
  <a href="#workers">For workers</a><a href="#employers">For employers</a><a href="#outside">Deals outside Obreros</a><a href="#everyone">For everyone</a>
</nav>
<p><x-bi en="Workers agree to the worker part. Employers agree to the employer part. Both agree to the parts on deals outside Obreros and for everyone."
  hil="Ang trabahador nagasugot sa bahin para sa trabahador. Ang employer nagasugot sa bahin para sa employer. Ang duha nagasugot sa bahin parte sa kasabutan sa gwa sang Obreros kag sa bahin para sa tanan."/></p>

<section id="workers" class="card">
  <h2>For workers <span class="hil" lang="hil">Para sa mga trabahador</span></h2>
  @include('partials.legal-list', ['items' => [
    ['You never pay.', 'Registering, applying and getting hired through Obreros are free. If anyone asks you for a fee to get a job, do not pay. Report them.',
      'Libre ang pagrehistro, pag-apply kag pagkuha sang obra sa Obreros. Kon may magpabayad sa imo para sa obra, indi magbayad. I-report sila.'],
    ['Use your own true papers.', 'Your bio data, valid ID and barangay clearance must be real, current and yours.',
      'Dapat matuod, bag-o kag imo gid ang bio data, valid ID kag barangay clearance.'],
    ['You must be verified to apply.', 'You can apply for jobs after your papers are checked and approved.',
      'Makaapply ka sa obra pagkatapos ma-check kag maaprubahan ang imo mga papeles.'],
    ['Tell the truth about your skills.', 'Only list work you can do. For work that needs a license or certificate, you must have a valid one.',
      'Ibutang lang ang obra nga kaya mo. Kon kinahanglan sang lisensya ukon sertipiko, dapat may ara ka sing valid.'],
    ['Do what you agreed.', 'Come on the day you agreed and do the work. If you cannot come, tell the employer early.',
      'Magkadto sa adlaw nga ginkasugtan kag himuon ang obra. Kon indi ka makakadto, hambalan dayon ang employer.'],
    ['You choose.', 'You can refuse any job, and you decide whether to share your number.',
      'Pwede ka magbalibad sa bisan ano nga obra. Ikaw ang magbuot kon ihatag mo ang imo numero.'],
  ]])
</section>

<section id="employers" class="card">
  <h2>For employers <span class="hil" lang="hil">Para sa mga employer</span></h2>
  @include('partials.legal-list', ['items' => [
    ['Never charge a worker.', 'Do not ask a worker for a fee, deposit or payment of any kind to get a job. We remove accounts that do, and may report them to DOLE or the police.',
      'Indi magpangayo sang bayad, deposito ukon bisan ano nga kwarta sa trabahador para makaobra. Ginakuha namon ang account nga nagahimo sini kag pwede namon i-report sa DOLE ukon pulis.'],
    ['You must be approved first.', 'You can browse workers, post jobs and send messages only after your account is approved.',
      'Makakita ka sang mga trabahador, makapost sang obra kag makamensahe lang pagkatapos maaprubahan ang imo account.'],
    ['Post real jobs.', 'Say the true work, place, dates and pay. Do not post a job you do not plan to fill.',
      'Isulat ang matuod nga obra, lugar, petsa kag sweldo. Indi magpost sang obra nga wala sing matuod.'],
    ['Pay in full and on time.', 'Pay what you agreed on the day you agreed, and at least the minimum wage where the law requires it.',
      'Ihatag ang bug-os nga sweldo sa adlaw nga ginkasugtan, kag indi magnubo sa minimum wage kon amo ang ginamando sang layi.'],
    ['Follow labor law.', 'You are the one hiring, so you are responsible for the duties the law gives an employer, such as SSS, PhilHealth, Pag-IBIG and safe work. Hiring a kasambahay needs a written contract (RA 10361).',
      'Ikaw ang nagakuha sang trabahador, gani ikaw ang may responsibilidad sa ginamando sang layi, pareho sang SSS, PhilHealth, Pag-IBIG kag luwas nga obra. Ang kasambahay kinahanglan sang nakasulat nga kontrata (RA 10361).'],
    ['Check the person yourself too.', 'Verified means that papers were checked on that day. It does not promise how someone will work or behave.',
      'Ang Verified nagakahulugan nga na-check ang papeles sadto nga adlaw. Indi ini promisa kon paano sila mag-obra ukon maggawi.'],
    ['Protect what you learn.', 'Use a worker\'s name, number and details only for hiring. Do not post, sell or share them.',
      'Gamiton lang ang ngalan, numero kag detalye sang trabahador para sa pagkuha sang obra. Indi ini i-post, ibaligya ukon ipanghatag.'],
  ]])
</section>

<section id="outside" class="card accent">
  <h2>Deals outside Obreros are not covered <span class="hil" lang="hil">Indi sakop ang kasabutan sa gwa sang Obreros</span></h2>
  @include('partials.legal-list', ['items' => [
    ['What counts as inside Obreros:', 'The worker and employer both have approved accounts, and the work, dates and pay are written in the job post or in Obreros messages.',
      'Ang trabahador kag employer pareho may aprubado nga account, kag ang obra, petsa kag sweldo nakasulat sa job post ukon sa mensahe sa Obreros.'],
    ['What we do for those deals:', 'You can report a problem to us. We can look at the report, warn, hide or ban an account, and show you where to go for help.',
      'Pwede ka mag-report sa amon. Pwede namon tan-awon ang report, paandaman, tagoon ukon i-ban ang account, kag itudlo kon diin ka makapangayo sang bulig.'],
    ['What is outside:', 'Anything agreed only by text, call, Facebook or in person, or with someone who has no approved account. We have no record of it, so we cannot check it or act on what was agreed.',
      'Bisan ano nga ginkasugtan lang sa text, tawag, Facebook ukon personal, ukon sa tawo nga wala sing aprubado nga account. Wala kami sing rekord, gani indi namon ini ma-check ukon maaksyunan.'],
    ['Money, inside or outside:', 'Obreros does not hold, send or guarantee pay, and does not insure any work. Pay goes straight from the employer to the worker.',
      'Ang Obreros wala nagahawid, nagapadala ukon nagagarantiya sang sweldo, kag wala nagaseguro sang obra. Ang sweldo direkta halin sa employer pakadto sa trabahador.'],
    ['You still have your rights.', 'Even if a deal is outside Obreros, the law still protects you. You can go to your barangay, DOLE (hotline 1349) or the police.',
      'Bisan sa gwa sang Obreros ang kasabutan, protektado ka gihapon sang layi. Pwede ka magkadto sa barangay, DOLE (hotline 1349) ukon pulis.'],
  ]])
</section>

<section id="everyone" class="card">
  <h2>For everyone <span class="hil" lang="hil">Para sa tanan</span></h2>
  @include('partials.legal-list', ['items' => [
    ['What Obreros is.', 'Obreros is a directory that helps workers and employers find each other. Obreros is not the employer of any worker and is not a party to any job.',
      'Ang Obreros isa ka listahan nga nagabulig sa trabahador kag employer nga makit-an ang isa kag isa. Indi ang Obreros ang employer kag indi ini upod sa kasabutan.'],
    ['You must be 18 or older.', 'One person, one account. Keep your password to yourself.',
      'Dapat 18 anyos pataas ka. Isa ka tawo, isa ka account. Indi ipanghatag ang imo password.'],
    ['Be respectful.', 'No harassment, threats, discrimination, adult content, fake papers or using another person\'s name.',
      'Bawal ang pagpang-abuso, pagpamahog, diskriminasyon, malaw-ay nga butang, peke nga papeles ukon paggamit sang ngalan sang iban.'],
    ['If you break these rules,', 'we can warn you, hide your profile, or suspend or ban your account. We will tell you why, and you can ask us once to look at it again.',
      'pwede ka namon paandaman, tagoon ang imo profile, ukon i-suspend ukon i-ban ang imo account. Isugid namon kon ngaa, kag pwede ka magpangabay sing isa ka beses nga tan-awon liwat.'],
    ['Limits.', 'We check papers with care, but we cannot promise that every person is honest or that the site always works. Nothing in these terms takes away a right the law gives you, or our own duties under the law.',
      'Ginacheck namon sing maayo ang papeles, pero indi namon mapromisa nga ang tanan matampad ukon nga pirmi nagaandar ang site. Wala sing kondisyon diri nga nagakuha sang kinamatarung nga ginahatag sang layi sa imo, ukon sang amon responsibilidad sa layi.'],
    ['Your information.', 'The privacy notice explains what we keep and who sees it. You agree to it separately.',
      'Ginapaathag sang privacy notice kon ano ang amon ginatago kag kon sin-o ang makakita. Lain ang imo pagsugot sini.'],
    ['Changes.', 'When these terms change, we put the new date at the top and ask you to agree again when you next use your account.',
      'Kon may magbag-o sa sini nga kondisyon, ibutang namon ang bag-o nga petsa sa ibabaw kag pangabayon ka nga magsugot liwat sa sunod mo nga paggamit sang account.'],
    ['Law and language.', 'Philippine law applies. If the English and Hiligaynon do not match, the English is followed.',
      'Ang layi sang Pilipinas ang ginasunod. Kon indi magtugma ang English kag Hiligaynon, ang English ang sundon.'],
  ]])
  <p><a href="{{ route('privacy') }}">Read the privacy notice</a> · <a href="{{ route('safety') }}">Safety center</a></p>
</section>
@endsection
