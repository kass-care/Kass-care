<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Win-back: a facility that signed up but never got started gets a fresh free trial. */
class TrialRestarted extends Notification
{
    use Queueable;

    public function __construct(public int $days, public string $facilityName) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->facilityName}: your KassCare account is ready, free for {$this->days} days")
            ->greeting("Hello {$notifiable->name},")
            ->line("Thank you for signing up {$this->facilityName} for KassCare. We have improved how new homes get started: you now get {$this->days} days free, with no card needed.")
            ->line('In your first 15 minutes you can add your residents, invite your caregivers by email, and set up medications and care plans. Caregivers then check in, log care and give medications from their phone.')
            ->action('Open KassCare', url('/login'))
            ->line('Forgot your password? Use "Forgot password" on the sign-in page. Want a 10-minute walkthrough? Reply to this email or call ' . config('legal.phone') . '.');
    }
}
