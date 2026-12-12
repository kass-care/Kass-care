<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Emails the family a link to view and pay an invoice. No health details. */
class InvoiceIssued extends Notification
{
    use Queueable;

    public function __construct(public Invoice $invoice) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $i = $this->invoice;
        $home = $i->facility?->name ?? 'your care home';
        $mail = (new MailMessage)
            ->subject("Invoice {$i->number} from {$home}")
            ->greeting("Hello {$i->bill_to_name},")
            ->line("{$home} has sent you invoice {$i->number} for " . Invoice::money($i->balanceCents()) . '.');
        if ($i->due_date) {
            $mail->line('It is due by ' . $i->due_date->format('F j, Y') . '.');
        }
        $mail->action('View and pay', $i->payUrl());
        if ($i->facility?->stripe_connect_ready) {
            $mail->line('You can pay securely online by card or bank account.');
        }

        return $mail->line("Questions about this bill? Please contact {$home}" . ($i->facility?->phone ? ' at ' . $i->facility->phone : '') . '.')
            ->salutation('Thank you');
    }
}
