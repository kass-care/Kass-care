<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails the KassCare team when a page crashes, so we hear about it before
 * a customer calls. The email has no patient information: only the kind of
 * error, the code line and the page address (without its ?query).
 * The same error is sent once per quiet period, with a count.
 */
class ErrorAlert
{
    /** Errors that are normal (wrong address, not allowed, form mistakes) are not emailed. */
    private const IGNORE = [
        \Illuminate\Auth\AuthenticationException::class,
        \Illuminate\Auth\Access\AuthorizationException::class,
        \Illuminate\Validation\ValidationException::class,
        \Illuminate\Session\TokenMismatchException::class,
        \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface::class,
        \Illuminate\Database\Eloquent\ModelNotFoundException::class,
        \Illuminate\Http\Exceptions\ThrottleRequestsException::class,
    ];

    public static function report(Throwable $e): void
    {
        try {
            if (! app()->environment('production') || ! config('monitoring.alert_email')) {
                return;
            }
            foreach (self::IGNORE as $class) {
                if ($e instanceof $class) {
                    return;
                }
            }

            $file = str_replace(base_path() . '/', '', $e->getFile());
            $key = 'kc-error-alert:' . md5(get_class($e) . $file . $e->getLine());
            $count = (int) Cache::get($key . ':n', 0) + 1;
            Cache::put($key . ':n', $count, now()->addDay());
            if (Cache::has($key)) {
                return; // already emailed recently; the count grows for the next email
            }
            Cache::put($key, true, now()->addMinutes(config('monitoring.error_quiet_minutes', 30)));

            $req = app()->runningInConsole() ? null : request();
            $user = $req?->user();
            $lines = [
                'Something broke in KassCare.',
                '',
                'Error: ' . class_basename($e),
                'Where: ' . $file . ' line ' . $e->getLine(),
                'Page: ' . ($req ? $req->method() . ' /' . ltrim($req->path(), '/') : 'background job (' . implode(' ', array_slice($_SERVER['argv'] ?? [], 1, 2)) . ')'),
                'Signed-in user: ' . ($user ? "#{$user->id} ({$user->role})" : 'none'),
                'Time: ' . now(config('app.local_timezone'))->format('M j, Y g:i A T'),
                'Times seen in the last day: ' . $count,
                '',
                'Full details are in the server log: storage/logs/laravel.log',
                'For privacy this email has no patient information.',
            ];
            Mail::raw(implode("\n", $lines), function ($m) {
                $m->to(config('monitoring.alert_email'))->subject('KassCare error alert');
            });
        } catch (Throwable) {
            // An alert must never cause another error.
        }
    }
}
