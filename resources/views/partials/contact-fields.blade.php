{{-- How Obreros staff can reach you. Used on the worker and employer profile forms. --}}
<fieldset class="field" style="border:0;padding:0">
  <legend style="font-weight:600;margin-bottom:8px"><x-bi en="How staff can reach you" hil="Paano ka makontak sang staff"/></legend>
  <div class="field"><label for="phone"><x-bi en="Your mobile number (optional)" hil="Imo numero sang cellphone (kon may ara)"/></label>
    <input id="phone" type="tel" name="phone" inputmode="tel" autocomplete="tel" placeholder="0917 555 0142" value="{{ old('phone', $user->phone) }}"><x-field-error name="phone"/></div>
  <p class="small muted"><x-bi en="No phone? Add a relative or neighbor we can call to talk with you. Staff use it only to check your account. Employers never see it unless you share it." hil="Wala cellphone? Idugang ang paryente ukon kaingod nga matawgan namon para makaistorya ka. Gamiton lang ini sang staff. Indi ini makita sang employer kon indi mo ipakita."/></p>
  <div class="grid cols-2">
    <div class="field"><label for="contact_name"><x-bi en="Relative's name (optional)" hil="Ngalan sang paryente"/></label>
      <input id="contact_name" type="text" name="contact_name" maxlength="60" placeholder="Maria (my sister)" value="{{ old('contact_name', $user->contact_name) }}"><x-field-error name="contact_name"/></div>
    <div class="field"><label for="contact_phone"><x-bi en="Relative's number (optional)" hil="Numero sang paryente"/></label>
      <input id="contact_phone" type="tel" name="contact_phone" inputmode="tel" placeholder="0917 555 0142" value="{{ old('contact_phone', $user->contact_phone) }}"><x-field-error name="contact_phone"/></div>
  </div>
</fieldset>
