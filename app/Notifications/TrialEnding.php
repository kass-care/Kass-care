<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TrialEnding extends Notification
{
    use Queueable;

    public function __construct(public int $daysLeft, public string $planName, public string $price) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $when = $this->daysLeft <= 1 ? 'tomorrow' : "in {$this->daysLeft} days";

        return (new MailMessage)
            ->subject("Your KassCare free trial ends {$when}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your KassCare free trial ends {$when}. To keep using KassCare without a break, choose your plan: {$this->planName}, {$this->price}.")
            ->line('Your records stay safe either way. If the trial ends before you subscribe, nothing is deleted. You just need to subscribe to get back in.')
            ->action('Choose my plan', url('/billing'))
            ->line('Questions, or need more time? Reply to this email or call ' . config('legal.phone') . '.');
    }
}
