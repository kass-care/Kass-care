<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Welcome email for a new facility owner or provider, with first steps. */
class WelcomeOwner extends Notification
{
    use Queueable;

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Welcome to KassCare')
            ->greeting("Welcome, {$notifiable->name}!");

        if ($notifiable->role === 'provider') {
            $mail->line('Your 30-day free trial has started. Here is how to get going:')
                ->line('1. Accept the Business Associate Agreement (you will see it when you sign in).')
                ->line('2. Fill in your billing profile: NPI, Tax ID, address and fees.')
                ->line('3. Add a patient, or ask a facility to connect you.')
                ->line('4. Start a visit note, sign it, and bill it in a few clicks.');
        } else {
            $mail->line('Your facility account is ready, and your 30-day free trial has started. Here is how to get going:')
                ->line('1. Accept the Business Associate Agreement (you will see it when you sign in).')
                ->line('2. Add your residents.')
                ->line('3. Invite your caregivers. Each gets an email to set their own password.')
                ->line('4. Add medications and schedule visits. Caregivers see them on their phone.');
        }

        return $mail->action('Open KassCare', url('/dashboard'))
            ->line('Questions? Reply to this email or call ' . config('legal.phone') . '.');
    }
}
