<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Sends a text message through Twilio when it is set up (TWILIO_SID,
 * TWILIO_TOKEN, TWILIO_FROM in .env). Callers must never put resident
 * names or health details in the text.
 */
class Sms
{
    public static function enabled(): bool
    {
        return (bool) (config('services.twilio.sid') && config('services.twilio.token') && config('services.twilio.from'));
    }

    /** US numbers: "(206) 602-8000" -> "+12066028000". Returns null if it does not look like a phone number. */
    public static function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) === 10) {
            return '+1' . $digits;
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
            return '+' . $digits;
        }
        if (str_starts_with(trim((string) $phone), '+') && strlen($digits) >= 10 && strlen($digits) <= 15) {
            return '+' . $digits;
        }

        return null;
    }

    public static function send(?string $to, string $message): bool
    {
        $to = self::normalize($to);
        if (! $to || ! self::enabled()) {
            return false;
        }
        try {
            $client = new \Twilio\Rest\Client(config('services.twilio.sid'), config('services.twilio.token'));
            $client->messages->create($to, ['from' => config('services.twilio.from'), 'body' => $message]);

            return true;
        } catch (\Throwable $e) {
            Log::warning('KassCare text message failed: ' . $e->getMessage());

            return false;
        }
    }
}
