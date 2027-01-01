Good day, {!! $invitation->name !!}.

@if($invitation->isPasswordReset())
{!! $invitation->inviter->approverName() !!} sent you this link to set a new password for your Obreros account:
@else
{!! $invitation->inviter->approverName() !!} added you to Obreros as {!! $invitation->position !!}, {!! $invitation->office() !!}. Activate your account here:
@endif

{!! $url !!}

The link works once, until {{ $invitation->expires_at->timezone('Asia/Manila')->format('j F Y, g:i A') }}. Don't forward it.
Isa lang ka beses magamit ang link. Indi ini ipasa sa iban.

Not expecting this? Ignore this email and no account will be made.
