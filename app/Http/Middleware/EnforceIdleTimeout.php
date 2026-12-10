<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto log-out after inactivity (config/security.php idle_minutes).
 *
 * 1. On the server: if the last request was too long ago, sign out.
 * 2. In the browser: every signed-in page gets a small timer that warns
 *    one minute before, then signs out and clears the screen, even if
 *    nobody clicks anything. Activity in any open tab keeps all tabs alive.
 */
class EnforceIdleTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $minutes = max(1, (int) config('security.idle_minutes', 15));

        if (Auth::check()) {
            $last = (int) $request->session()->get('last_activity_at', 0);

            if ($last && (time() - $last) > $minutes * 60) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $message = "For patient privacy you were signed out after {$minutes} minutes with no activity. Please sign in again.";

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 401);
                }

                return redirect()->route('login')->with('status', $message);
            }

            // Any request counts, including the timer's heartbeat, which the
            // page sends only when the person really typed, clicked or scrolled.
            $request->session()->put('last_activity_at', time());
        }

        $response = $next($request);

        if (Auth::check()) {
            $this->injectTimer($request, $response, $minutes);
        }

        return $response;
    }

    private function injectTimer(Request $request, Response $response, int $minutes): void
    {
        $type = (string) $response->headers->get('Content-Type', '');
        if ($request->expectsJson() || ($type !== '' && ! str_contains($type, 'text/html'))) {
            return;
        }
        if (! method_exists($response, 'getContent') || $response->getStatusCode() >= 300) {
            return;
        }

        $content = (string) $response->getContent();
        $pos = strripos($content, '</body>');
        if ($pos === false || str_contains($content, 'id="kc-idle-timer"')) {
            return;
        }

        $snippet = view('partials.idle-timer', ['idleMinutes' => $minutes])->render();
        $response->setContent(substr($content, 0, $pos) . $snippet . substr($content, $pos));
    }
}
