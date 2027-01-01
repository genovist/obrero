<!DOCTYPE html>
<html lang="en"><body style="margin:0;padding:24px;background:#ffffff;color:#151c33;font:16px/1.5 Arial,sans-serif">
<div style="max-width:520px;margin:0 auto">
<p style="font:28px Georgia,serif;color:#0e2a7c;margin:0 0 16px">Obreros</p>
<p>Good day, {{ $invitation->name }}.</p>
@if($invitation->isPasswordReset())
<p>{{ $invitation->inviter->approverName() }} sent you this link to set a new password for your Obreros account.</p>
@else
<p>{{ $invitation->inviter->approverName() }} added you to Obreros as {{ $invitation->position }}, {{ $invitation->office() }}. Obreros is a directory of verified workers. Your account lets you check the papers of workers and employers from {{ $invitation->office() }}.</p>
@endif
<p style="margin:24px 0"><a href="{{ $url }}" style="background:#0e2a7c;color:#ffffff;padding:14px 22px;border-radius:6px;text-decoration:none;font-weight:bold">{{ $invitation->isPasswordReset() ? 'Set a new password' : 'Activate my account' }}</a></p>
<p>The link works once, until {{ $invitation->expires_at->timezone('Asia/Manila')->format('j F Y, g:i A') }}. Don't forward it. Anyone who opens it can use your account.</p>
<p style="font-style:italic;color:#4d566e">Isa lang ka beses magamit ang link. Indi ini ipasa sa iban.</p>
<p style="font-size:13px;color:#4d566e">If the button doesn't work, copy this address into your browser:<br>{{ $url }}</p>
<p style="font-size:13px;color:#4d566e">Not expecting this? Ignore this email and no account will be made.</p>
</div></body></html>
