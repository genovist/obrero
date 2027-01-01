@extends('layouts.app')
@section('title', 'Terms and data privacy')
@section('wrap', 'narrow')
@section('content')
<h1>Please read and accept</h1>
<p class="hil" lang="hil">Palihog basaha kag batuna.</p>
<p><x-bi en="Our terms and privacy notice changed. Accept both to keep using your account." hil="May pagbag-o sa amon terms kag privacy notice. Batuna ang duha para padayon mo nga magamit ang imo account."/></p>
<form method="post" action="{{ route('agreements.store') }}" class="card">
  @csrf
  @include('partials.agreement-boxes')
  <button class="btn primary block" type="submit"><span class="btn-col"><x-bi en="Accept and continue" hil="Batuna kag magpadayon"/></span></button>
</form>
<p class="small muted" style="margin-top:12px"><x-bi en="Don't agree? You can log out. To delete your account and papers, contact Obreros." hil="Indi ka mag-ugyon? Pwede ka mag-log out. Para mapanas ang imo account kag mga papeles, kontaka ang Obreros."/></p>
@endsection
