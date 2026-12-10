<?php

namespace App\Http\Middleware;

use App\Models\Activity;
use App\Models\Client;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Patient access log (HIPAA): records who opened which patient's records,
 * when, from where and which screen. Read it in Super Admin > Activity
 * (search the patient's name, or "viewed patient").
 *
 * Works for any page whose address points to a patient, or to something that
 * belongs to a patient (note, visit, care log, medication, diagnosis, claim …).
 * The same person opening the same patient is logged at most once per 10 minutes.
 */
class LogPatientAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if (config('security.patient_access_log', true)
                && $request->isMethod('GET')
                && Auth::check()
                && $response->getStatusCode() === 200
                && ($client = $this->patientFrom($request))) {
                $this->record($request, $client);
            }
        } catch (\Throwable $e) {
            report($e); // never break a page because of the log
        }

        return $response;
    }

    private function patientFrom(Request $request): ?Client
    {
        $route = $request->route();
        if (! $route) {
            return null;
        }

        foreach ($route->parameters() as $name => $value) {
            if ($value instanceof Client) {
                return $value;
            }
            if ($value instanceof Model && ! empty($value->client_id)) {
                return Client::find($value->client_id);
            }
            if (in_array($name, ['client', 'patient', 'clientId', 'patientId', 'client_id'], true) && is_numeric($value)) {
                return Client::find((int) $value);
            }
            // Patient pages addressed by a bare id, e.g. provider/patients/{id}
            if ($name === 'id' && is_numeric($value)
                && preg_match('/(^|\.)(patients|clients)\./', (string) $route->getName())) {
                return Client::find((int) $value);
            }
        }

        return null;
    }

    private function record(Request $request, Client $client): void
    {
        $user = Auth::user();
        $key = 'patient-access:' . $user->id . ':' . $client->id;

        if (! Cache::add($key, 1, now()->addMinutes(10))) {
            return;
        }

        $clientName = $client->name
            ?? trim(($client->first_name ?? '') . ' ' . ($client->last_name ?? ''))
            ?: ('Patient #' . $client->id);

        Activity::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_role' => $user->role,
            'action' => 'viewed_patient',
            'target_type' => 'client',
            'target_id' => $client->id,
            'client_id' => $client->id,
            'client_name' => $clientName,
            'description' => 'Viewed patient records: ' . ($request->route()?->getName() ?? $request->path()),
            'meta' => ['url' => $request->path()],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);
    }
}
