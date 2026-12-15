<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class PasswordResetLinkMail extends Mailable
{
    use SerializesModels;

    public function __construct(
        public readonly string $resetUrl,
        public readonly int $expiresInMinutes,
        public readonly string $userName,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf('Reset your %s password', (string) config('app.name')),
        );
    }

    /**
     * Get custom headers to prevent Gmail conversation threading of reset links.
     */
    public function headers(): Headers
    {
        return new Headers(
            text: [
                'X-Entity-Ref-ID' => (string) Str::uuid(),
                'Auto-Submitted' => 'auto-generated',
            ],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            html: 'mail.auth.password-reset-link',
            text: 'mail.auth.password-reset-link-text',
            with: [
                'resetUrl' => $this->resetUrl,
                'expiresInMinutes' => $this->expiresInMinutes,
                'userName' => $this->userName,
                'appName' => (string) config('app.name'),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
