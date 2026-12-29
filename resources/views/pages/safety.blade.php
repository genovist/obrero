@extends('layouts.app')
@section('title', 'Safety center')
@section('content')
<h1>Deals recorded on Obreros are protected.</h1>
<p class="hil" lang="hil" style="font-size:1.1rem">Protektado ang kasabutan nga nakasulat sa Obreros.</p>
<p>If something goes wrong, a written record of the dates and the pay helps your barangay or DOLE act on it. A deal made only by text or word of mouth leaves nothing to show them.</p>
<div class="grid cols-2" style="margin-top:20px">
  <div class="card">
    <h2>For workers <span class="hil" lang="hil">Para sa mga trabahador</span></h2>
    <ul>
      <li><strong>Never pay to get a job.</strong> Asking a worker for a fee is illegal recruitment. Report it.</li>
      <li><strong>Meet first in a public place</strong>, or at the barangay hall.</li>
      <li><strong>Tell your family where you are</strong> working, and with whom.</li>
      <li><strong>Don't hand over your original ID.</strong> A photocopy is enough.</li>
    </ul>
  </div>
  <div class="card">
    <h2>For employers</h2>
    <ul>
      <li><strong>Don't pay large advances.</strong> Buy materials yourself, or pay for them against a receipt.</li>
      <li><strong>Pay what you agreed, on the day you agreed.</strong> Late pay is the most common complaint.</li>
      <li><strong>Hiring a kasambahay?</strong> The Kasambahay Law (RA 10361) requires a written contract and at least the regional minimum wage.</li>
      <li><strong>Check the Verified badge</strong> before letting anyone into your home.</li>
    </ul>
  </div>
</div>
<div class="card accent" style="margin-top:20px">
  <h2>In danger right now</h2>
  <table class="table">
    <tr><td><strong>911</strong></td><td>Police, fire, ambulance</td></tr>
    <tr><td><strong>Your barangay hall</strong></td><td>Victorias City</td></tr>
    <tr><td><strong>1349</strong></td><td>DOLE hotline</td></tr>
  </table>
  <p class="small" style="margin-top:10px">To report a person on Obreros privately, open their profile or your messages with them and tap <strong>Report a problem</strong>.</p>
</div>
@endsection
