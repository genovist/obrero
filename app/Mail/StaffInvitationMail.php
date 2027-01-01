<?php

namespace App\Mail;

use App\Models\StaffInvitation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class StaffInvitationMail extends Mailable
{
    public function __construct(public StaffInvitation $invitation, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->invitation->isPasswordReset()
            ? 'Set a new password for your Obreros account'
            : 'Activate your Obreros account for '.$this->invitation->office());
    }

    public function content(): Content
    {
        return new Content(view: 'mail.staff-invitation', text: 'mail.staff-invitation-text');
    }
}
