@extends('layouts.app')
@section('title', 'Face login')
@section('wrap', 'narrow')
@section('content')
<h1>Log in with your face</h1>
<p class="hil" lang="hil">Sulod gamit ang imo guya.</p>
<p><x-bi en="Use the same face unlock that opens your phone. Some phones ask for a fingerprint or PIN instead." hil="Gamita ang face unlock nga nagabukas sang imo cellphone. Ang iban nga cellphone nagapangayo sang fingerprint ukon PIN."/></p>

<div class="card" data-face-setup="{{ route('face.store') }}" data-options="{{ route('face.options') }}">
  <ul>
    <li><x-bi en="Your phone checks your face. Obreros never gets or keeps a photo or scan of it." hil="Ang imo cellphone ang nagasusi sang imo guya. Wala nagabaton ukon nagatago ang Obreros sang litrato ukon scan sini."/></li>
    <li><x-bi en="Anyone who can unlock this phone may be able to open your account. Don't set it up on a borrowed or shared phone." hil="Ang makabukas sini nga cellphone pwede makasulod sa imo account. Indi ini i-set up sa hinulam ukon ginaambitan nga cellphone."/></li>
    <li><x-bi en="Your username and password still work." hil="Magamit mo gihapon ang imo username kag password."/></li>
  </ul>
  @if($askPassword)
  <div class="field">
    <label for="current_password"><x-bi en="Your password" hil="Imo password"/></label>
    <input id="current_password" type="password" maxlength="72" autocomplete="current-password">
  </div>
  @endif
  <p class="error" role="alert" hidden style="color:var(--bad);font-weight:600"></p>
  <button class="btn primary block" type="button"><span class="btn-col"><x-bi en="Set up this phone" hil="I-set up ini nga cellphone"/></span></button>
  <div class="notice warn" data-unsupported hidden style="margin:12px 0 0"><x-bi en="This browser can't do face login. If you opened Obreros inside Facebook or Messenger, open it in Chrome or Safari. You can keep using your password." hil="Indi pwede ang face login sa sini nga browser. Kon ginbuksan mo ang Obreros sa Facebook ukon Messenger, buksi ini sa Chrome ukon Safari. Pwede mo gihapon gamiton ang imo password."/></div>
  <p class="small" style="margin:12px 0 0"><a href="{{ route('privacy') }}#face">How we protect your privacy</a></p>
</div>
@if($offerSkip)
  <p style="margin-top:16px"><a class="btn block" href="{{ route('face.skip') }}"><span class="btn-col"><x-bi en="Not now" hil="Indi anay subong"/></span></a></p>
@endif

@if($devices->isNotEmpty())
<h2 style="margin-top:28px">Devices with face login</h2>
<ul class="list">
  @foreach($devices as $d)
  <li class="row spread">
    <span><strong>{{ $d->name }}</strong><br><span class="small muted">Added {{ $d->created_at->timezone('Asia/Manila')->format('j M Y') }} · {{ $d->last_used_at ? 'last used '.$d->last_used_at->timezone('Asia/Manila')->format('j M Y, g:i A') : 'not used yet' }}</span></span>
    <form method="post" action="{{ route('face.destroy', $d->id) }}">@csrf @method('DELETE')<button class="btn small danger" type="submit" aria-label="Remove {{ $d->name }}">Remove</button></form>
  </li>
  @endforeach
</ul>
<p class="small muted"><x-bi en="Lost a phone? Remove it here." hil="Nadula ang cellphone? Kuhaa ini diri."/></p>
@endif
@endsection
