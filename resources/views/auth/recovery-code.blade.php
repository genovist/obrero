@extends('layouts.app')
@section('title', 'Your recovery code')
@section('wrap', 'narrow')
@section('content')
<h1>Write down your recovery code</h1>
<p class="hil" lang="hil">Isulat ang imo recovery code.</p>
<div class="card" style="text-align:center">
  <p style="font-size:1.8em;font-weight:700;letter-spacing:.12em;margin:8px 0;font-family:monospace">{{ $code }}</p>
</div>
<div class="notice">
  <x-bi en="If you forget your password, this code lets you make a new one without a phone or email. Write it on paper and keep it with your ID. We show it only once. Don't give it to anyone, not even Obreros staff." hil="Kon malipatan mo ang imo password, ini nga code ang gamiton mo para maghimo sang bag-o, bisan wala cellphone ukon email. Isulat ini sa papel kag tipigi upod sang imo ID. Isa lang ka beses namon ini ipakita. Indi ini ihatag bisan kay sin-o, bisan sa Obreros staff."/>
</div>
<p><a class="btn primary block" href="{{ $next }}"><x-bi en="I wrote it down" hil="Nasulat ko na"/></a></p>
@endsection
