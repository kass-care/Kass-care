<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "You've been added to KassCare: set your password." For caregivers and family. */
class AccountInvite extends Notification
{
    use Queueable;

    public function __construct(public string $url, public string $facilityName, public string $invitedBy) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $what = match ($notifiable->role) {
            'caregiver' => 'see your visits, check in and out, log care and record medications from your phone',
            'family' => 'see updates about your loved one',
            default => 'get started',
        };

        return (new MailMessage)
            ->subject("{$this->facilityName} invited you to KassCare")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->invitedBy} at {$this->facilityName} has created a KassCare account for you, so you can {$what}.")
            ->action('Set my password', $this->url)
            ->line('This link works for 7 days. If it has expired, ask ' . $this->facilityName . ' to send a new invite.')
            ->line('If you were not expecting this, you can ignore this email.');
    }
}
