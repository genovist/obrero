@extends('layouts.app')
@section('title', 'Privacy notice')
@section('wrap', 'reading')
@section('content')
@php([$email, $phone] = [config('legal.privacy_email'), config('legal.privacy_phone')])
<h1>Privacy notice</h1>
<p class="hil" lang="hil">Pahibalo parte sa imo personal nga impormasyon.</p>
<p class="small muted">Data Privacy Act of 2012 (RA 10173) · Version of {{ \Illuminate\Support\Carbon::parse(config('legal.version'))->format('j F Y') }}</p>
<div class="notice warn small">Draft for legal review. Not final.</div>

<div class="card accent">
  <h2>The short version <span class="hil" lang="hil">Ang malip-ot</span></h2>
  <ul class="legal">
    <li><x-bi en="We keep your details and papers to check who you are and to match workers with employers." hil="Ginatipigan namon ang imo detalye kag papeles para ma-check kon sin-o ka kag para magkit-anay ang trabahador kag employer."/></li>
    <li><x-bi en="Employers never see a worker's ID, clearance photo or bio data." hil="Indi makita sang employer ang ID, litrato sang clearance ukon bio data sang trabahador."/></li>
    <li><x-bi en="We do not sell your information or use it for ads." hil="Indi namon ginabaligya ang imo impormasyon ukon ginagamit sa advertisement."/></li>
    <li><x-bi en="You can ask to see it, correct it or delete it, for free." hil="Pwede mo ini ipangayo nga makita, tadlungon ukon panason, libre."/></li>
  </ul>
</div>

<section id="collect" class="card">
  <h2>1. What we keep <span class="hil" lang="hil">Ano ang amon ginatipigan</span></h2>
  @include('partials.legal-list', ['items' => [
    ['Your details:', 'username, name, birthday (workers), barangay, mobile number if you give one, and a relative\'s name and number if you give them. Please ask your relative first.',
      'username, ngalan, kaadlawan (trabahador), barangay, numero sang cellphone kon ihatag mo, kag ngalan kag numero sang paryente kon ihatag mo. Palihog lisensya anay sa imo paryente.'],
    ['Valid ID:', 'a photo of one government ID.', 'litrato sang isa ka ID halin sa gobyerno.'],
    ['Barangay clearance:', 'a photo of it, and the name, position and office of the person who approved it.',
      'litrato sini, kag ang ngalan, posisyon kag opisina sang nag-aprubar.'],
    ['Bio data (workers):', 'a photo or PDF. It may also show things like your address, religion, civil status and family. We do not need those for matching, so you may cover them.',
      'litrato ukon PDF. Pwede nga makita diri ang imo address, relihiyon, civil status kag pamilya. Indi namon ini kinahanglan, gani pwede mo ini tabunan.'],
    ['Other papers:', 'licenses or certificates, photos of your work, and business permits for employers.',
      'lisensya ukon sertipiko, litrato sang imo obra, kag business permit para sa employer.'],
    ['Your work:', 'kind of work, experience, daily rate, job posts, applications, messages and reports.',
      'klase sang obra, eksperyensya, sweldo kada adlaw, job post, application, mensahe kag report.'],
    ['Records:', 'when you agreed to which version of the terms and this notice, your last login, and your internet address and browser while you are logged in. We use one login cookie and no ad trackers.',
      'san-o ka nagsugot kag sa diin nga version, ang imo katapusan nga pag-log in, kag ang imo internet address kag browser samtang naka-log in. Isa lang ka cookie para sa log in kag wala sing tracker para sa advertisement.'],
    ['City and barangay staff:', 'name, position, government email, city, barangay, and who invited them and when.',
      'ngalan, posisyon, email sa gobyerno, syudad, barangay, kag kon sin-o ang nag-imbitar kag san-o.'],
  ]])
</section>

<section id="face" class="card">
  <h2>2. Face or fingerprint login <span class="hil" lang="hil">Pag-log in gamit ang guya ukon fingerprint</span></h2>
  @include('partials.legal-list', ['items' => [
    ['We never get your face.', 'Your own phone or computer checks your face, fingerprint or screen PIN. No photo, video or face data is sent to Obreros.',
      'Ang imo kaugalingon nga cellphone ukon kompyuter ang nagacheck sang imo guya, fingerprint ukon PIN. Wala sing litrato, video ukon datos sang guya nga ginapadala sa Obreros.'],
    ['What we keep:', 'a login key for each device, its technical details, a device name such as "Android phone", and when it was added and last used. The key cannot show us your face.',
      'isa ka login key kada device, ang teknikal nga detalye sini, ngalan sang device pareho sang "Android phone", kag kon san-o gindugang kag katapusan nga gingamit. Indi makita sa key ang imo guya.'],
    ['It is your choice.', 'You can always log in with your username and password instead.',
      'Ikaw ang magbuot. Pwede ka gihapon maka-log in gamit ang username kag password.'],
    ['When it is deleted:', 'at once when you remove the device, or when your password is reset by staff or with your recovery code. It also goes when your account is deleted.',
      'dayon kon kuhaon mo ang device, ukon kon i-reset sang staff ukon sang recovery code ang imo password. Madula man ini kon panason ang imo account.'],
    ['Your phone maker:', 'Google or Apple may copy the key between your own devices, under their own rules.',
      'Pwede kopyahon sang Google ukon Apple ang key sa iban mo nga device, suno sa ila kaugalingon nga pagsulundan.'],
  ]])
</section>

<section id="why" class="card">
  <h2>3. Why we use it <span class="hil" lang="hil">Ngaa ginagamit namon ini</span></h2>
  <ul class="legal">
    <li><x-bi en="To check that you are who you say you are, and that your papers are real." hil="Para ma-check nga ikaw gid ina, kag nga matuod ang imo mga papeles."/></li>
    <li><x-bi en="To show workers to approved employers, and jobs to workers." hil="Para ipakita ang trabahador sa aprubado nga employer, kag ang obra sa trabahador."/></li>
    <li><x-bi en="To keep people safe: handling reports, and warning workers when a message seems to ask for money. That warning is automatic. People, not computers, decide on approvals and bans." hil="Para luwas ang tanan: pag-atipan sang report, kag pagpaandam sa trabahador kon daw nagapangayo sang kwarta ang mensahe. Awtomatiko ini nga paandam. Tawo, indi kompyuter, ang nagadesisyon sa pag-aprubar kag pag-ban."/></li>
  </ul>
  <p><x-bi en="We rely on your consent for your ID, clearance and bio data, and on our agreement with you to run your account. We may also use or keep information when the law requires it."
    hil="Ang imo pagtugot ang amon basehan para sa ID, clearance kag bio data, kag ang amon kasabutan sa imo para mapadalagan ang account. Pwede man namon ini gamiton ukon tipigan kon ginamando sang layi."/></p>
</section>

<section id="who" class="card">
  <h2>4. Who can see it <span class="hil" lang="hil">Sin-o ang makakita</span></h2>
  @include('partials.legal-list', ['items' => [
    ['Approved employers:', 'a worker\'s first name, last initial, work, barangay, rate, badges and work photos, and who approved the barangay clearance. The number only if the worker shares it.',
      'una nga ngalan, una nga letra sang apelyido, obra, barangay, sweldo, badge kag litrato sang obra sang trabahador, kag kon sin-o ang nag-aprubar sang clearance. Ang numero lang kon ihatag sang trabahador.'],
    ['Workers:', 'an employer\'s first name and last initial, or business name, and barangay.',
      'una nga ngalan kag una nga letra sang apelyido sang employer, ukon ngalan sang negosyo, kag barangay.'],
    ['Obreros staff:', 'your details and papers, to check your account or a report.',
      'ang imo detalye kag papeles, para ma-check ang imo account ukon ang report.'],
    ['City staff (LGU):', 'the details and papers of people applying in their city, to approve them.',
      'ang detalye kag papeles sang mga nagaapply sa ila syudad, para aprubahan.'],
    ['Barangay staff:', 'the details and papers of people applying in their own barangay only.',
      'ang detalye kag papeles sang mga nagaapply sa ila lang kaugalingon nga barangay.'],
    ['Companies that help run the site:', 'Hostinger, which hosts it, and an SMS company if we text you. Our letter styles load from Google, which sees your internet address. Some of their computers may be outside the Philippines.',
      'Hostinger, nga nagahost sang site, kag ang kompanya sang SMS kon i-text ka namon. Ang estilo sang letra halin sa Google, nga makakita sang imo internet address. Ang iban nila nga kompyuter basi ara sa gwa sang Pilipinas.'],
    ['Police, DOLE or a court:', 'only when the law requires it or to protect someone from harm.',
      'kon ginamando lang sang layi ukon para maprotektahan ang tawo sa peligro.'],
  ]])
  <p><x-bi en="Every time staff open your ID or papers, we record who opened it and when." hil="Kada bukas sang staff sang imo ID ukon papeles, ginarekord namon kon sin-o kag san-o."/></p>
</section>

<section id="keep" class="card">
  <h2>5. How we protect it, and for how long <span class="hil" lang="hil">Paano namon ginaprotektahan kag kon tubtob san-o</span></h2>
  <ul class="legal">
    <li><x-bi en="Papers are encrypted and are never on a public link. Passwords are scrambled so that we cannot read them." hil="Naka-encrypt ang papeles kag wala sa publiko nga link. Indi namon mabasa ang imo password."/></li>
    <li><x-bi en="We keep your information while your account is open." hil="Ginatipigan namon ang imo impormasyon samtang bukas ang imo account."/></li>
    <li><x-bi en="After you close it, we delete your papers within 90 days, unless a report about you is still open or the law tells us to keep them. We keep the record of who opened your papers, as proof." hil="Kon isira mo ini, panason namon ang imo papeles sa sulod sang 90 ka adlaw, luwas kon may bukas pa nga report parte sa imo ukon kon ginamando sang layi. Ginatipigan namon ang rekord kon sin-o ang nagbukas sang imo papeles, bilang pamatuod."/></li>
    <li><x-bi en="If your information leaks and could harm you, we tell you and the National Privacy Commission within 72 hours of finding out." hil="Kon may nakagwa nga impormasyon nga makahalit sa imo, hambalan ka namon kag ang National Privacy Commission sa sulod sang 72 ka oras halin nga nahibaluan namon."/></li>
  </ul>
</section>

<section id="rights" class="card">
  <h2>6. Your rights <span class="hil" lang="hil">Ang imo mga kinamatarung</span></h2>
  <p><x-bi en="It is free to use these rights. We answer within 15 days, after confirming it is really you." hil="Libre ang paggamit sang sini nga kinamatarung. Magasabat kami sa sulod sang 15 ka adlaw, pagkatapos makumpirma nga ikaw gid ina."/></p>
  <ul class="legal">
    <li><x-bi en="Know what we do with your information, and see or get a copy of it." hil="Mahibaluan kon ano ang ginahimo namon sa imo impormasyon, kag makita ukon makakuha sang kopya."/></li>
    <li><x-bi en="Correct anything wrong." hil="Tadlungon ang sala."/></li>
    <li><x-bi en="Object to a use, or ask us to block or delete it." hil="Magbalibad sa paggamit, ukon ipa-block ukon ipapanas ini."/></li>
    <li><x-bi en="Take back your consent at any time. We then cannot keep you verified, so your profile or job posts stop showing." hil="Bawion ang imo pagtugot bisan san-o. Indi ka na namon mapabilin nga verified, gani indi na makita ang imo profile ukon job post."/></li>
    <li><x-bi en="Be paid for harm caused by wrong or unlawful use, and complain to the National Privacy Commission (privacy.gov.ph)." hil="Mabayaran sa halit bangod sang sala ukon ilegal nga paggamit, kag magreklamo sa National Privacy Commission (privacy.gov.ph)."/></li>
  </ul>
</section>

<section id="contact" class="card">
  <h2>7. Contact us <span class="hil" lang="hil">Kontaka kami</span></h2>
  <p>Obreros Data Protection Officer, Victorias City, Negros Occidental</p>
  @if($email)<p>Email: <a href="mailto:{{ $email }}">{{ $email }}</a></p>@endif
  @if($phone)<p>Phone: {{ $phone }}</p>@endif
  @if(! $email && ! $phone)<p class="muted"><x-bi en="We are setting up a contact email and will post it here." hil="Ginahimo pa namon ang email para sa kontak kag ibutang namon diri."/></p>@endif
  <p class="small muted"><x-bi en="When this notice changes, we put the new date at the top and ask for your consent again." hil="Kon may magbag-o sa sini nga pahibalo, ibutang namon ang bag-o nga petsa sa ibabaw kag mangayo liwat sang imo pagtugot."/></p>
</section>
@endsection
