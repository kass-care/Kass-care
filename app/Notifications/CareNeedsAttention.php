<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "Something needs your attention" email for a home owner. It says only
 * how many visits or doses were missed — no names or health details — and
 * links to the app, where the details are.
 */
class CareNeedsAttention extends Notification
{
    use Queueable;

    public function __construct(public string $facilityName, public int $lateVisits, public int $missedMeds) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public static function summary(string $facilityName, int $lateVisits, int $missedMeds): string
    {
        $parts = [];
        if ($lateVisits) {
            $parts[] = $lateVisits . ' ' . ($lateVisits === 1 ? 'visit has' : 'visits have') . ' no check-in';
        }
        if ($missedMeds) {
            $parts[] = $missedMeds . ' medication ' . ($missedMeds === 1 ? 'dose was' : 'doses were') . ' not signed';
        }

        return 'KassCare: at ' . $facilityName . ', ' . implode(' and ', $parts) . '. Open KassCare to see details: ' . url('/alerts');
    }

    public function toMail($notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('KassCare: care needs your attention at ' . $this->facilityName)
            ->greeting('Hello ' . $notifiable->name . ',');
        if ($this->lateVisits) {
            $mail->line($this->lateVisits . ' scheduled ' . ($this->lateVisits === 1 ? 'visit has' : 'visits have') . ' no check-in yet.');
        }
        if ($this->missedMeds) {
            $mail->line($this->missedMeds . ' medication ' . ($this->missedMeds === 1 ? 'dose was' : 'doses were') . ' due but not signed on the eMAR.');
        }

        return $mail->action('See the details', url('/alerts'))
            ->line('For privacy, names and health details are only shown inside KassCare.')
            ->line('You can change these alerts under Missed-care alerts in KassCare.');
    }
}
