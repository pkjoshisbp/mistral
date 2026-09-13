<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class VisitorAgentReplyNotification extends Mailable
{
    use Queueable, SerializesModels;

    public array $payload;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public function build()
    {
        $organization = $this->payload['organization'] ?? null;
        $organizationName = trim((string) ($organization?->name ?? 'Support'));
        $contactEmail = trim((string) ($organization?->contact_email ?? ''));
        $settings = is_array($organization?->settings ?? null) ? $organization->settings : [];

        $mail = $this->subject("New reply from {$organizationName}")
            ->view('emails.visitor-agent-reply-notification')
            ->text('emails.visitor-agent-reply-notification-text')
            ->with($this->payload);

        if (filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
            $mail->replyTo($contactEmail, $organizationName);
        }

        $bccAddresses = $settings['agent_reply_visitor_email_bcc'] ?? [];
        if (is_string($bccAddresses)) {
            $bccAddresses = preg_split('/[,;\s]+/', $bccAddresses) ?: [];
        }
        $bccAddresses = array_values(array_unique(array_filter(
            is_array($bccAddresses) ? array_map('trim', $bccAddresses) : [],
            static fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        )));
        if (!empty($bccAddresses)) {
            $mail->bcc($bccAddresses);
        }

        return $mail;
    }
}
