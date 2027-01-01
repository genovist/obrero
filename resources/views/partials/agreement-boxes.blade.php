{{-- The two required boxes: terms and data privacy. Needs $role (worker, employer or staff). --}}
@php($part = ['worker' => '#workers', 'employer' => '#employers'][$role] ?? '')
<label class="check"><input type="checkbox" name="terms" value="1" required>
  <span>I have read and agree to the <a href="{{ route('terms').$part }}" target="_blank">Terms and Conditions{{ ['worker' => ' for workers', 'employer' => ' for employers'][$role] ?? '' }}</a>.
  <span class="hil" lang="hil">Nabasa ko kag nagasugot ako sa mga Terms and Conditions.</span></span></label>
@if($role === 'staff')
<label class="check"><input type="checkbox" name="consent" value="1" required>
  <span>Data Privacy Act of 2012: I allow Obreros to keep my name, position and government email, and to show my name, position and office beside the papers I approve, as explained in the <a href="{{ route('privacy') }}" target="_blank">Privacy notice</a>.
  <span class="hil" lang="hil">Ginatugutan ko ang Obreros nga tipigan ang akon ngalan, posisyon kag email, kag ipakita ini sa mga papeles nga akon ginaprobahan.</span></span></label>
@else
<label class="check"><input type="checkbox" name="consent" value="1" required>
  <span>Data Privacy Act of 2012: I allow Obreros to keep my details, ID and papers, and to let Obreros staff and the staff of my own city and barangay open them to verify me, as explained in the <a href="{{ route('privacy') }}" target="_blank">Privacy notice</a>.
  <span class="hil" lang="hil">Ginatugutan ko ang Obreros nga tipigan ang akon ID kag mga papeles, kag ipatan-aw ini sa staff sang Obreros, sang akon siyudad kag sang akon barangay para ma-verify ako.</span></span></label>
@endif
<x-field-error name="terms"/><x-field-error name="consent"/>
