{{-- How staff can check this person is real. $subject is a User. --}}
@if(! $subject->hasPhone() && ! $subject->contact_phone)
  <div class="notice bad small"><strong>No mobile number.</strong> Check this person face to face (or on a video call through a relative) before you approve.</div>
@elseif(! $subject->hasPhone())
  <div class="notice bad small"><strong>No own mobile number.</strong> Call the contact, {{ $subject->contact_name ?: 'a relative' }}, on {{ $subject->prettyPhone($subject->contact_phone) }}, and speak with {{ $subject->profile()?->first_name ?? 'the person' }} before you approve.</div>
@elseif(! $subject->phoneConfirmed())
  <div class="notice bad small"><strong>Number not confirmed by SMS.</strong> Call or text {{ $subject->prettyPhone() }} and check that the person who answers is {{ $subject->profile()?->first_name ?? 'the account owner' }} before you approve.</div>
@endif
