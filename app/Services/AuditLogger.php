<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

/**
 * Writes the HIPAA access log (who did what to which record, when, from where).
 * Works with both ways it is called in the app:
 *   AuditLogger::log('Authentication', 'Login', 'User logged in ...');
 *   AuditLogger::log(action: 'patient_viewed', targetType: 'client', targetId: 5, clientId: 5, clientName: 'Mary', meta: [...]);
 * Logging must never break the page, so errors are reported, not thrown.
 */
class AuditLogger
{
    public static function log(
        $module = null,
        $action = null,
        $description = null,
        ?string $targetType = null,
        $targetId = null,
        $clientId = null,
        ?string $clientName = null,
        $meta = null,
    ): void {
        try {
            $user = Auth::user();
            $metaArr = is_array($meta) ? $meta : ($meta ? ['info' => $meta] : []);
            if ($module && $action) {
                $metaArr['module'] = $module;
            } elseif ($module && ! $action) {
                $action = $module; // called with the action only
            }
            $metaArr['facility_id'] ??= session('facility_id') ?? $user?->facility_id;

            AuditLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'user_role' => $user?->role,
                'action' => (string) $action,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'client_id' => $clientId,
                'client_name' => $clientName,
                'description' => $description,
                'meta' => $metaArr, // the model stores it as JSON
                'ip_address' => request()?->ip(),
                'user_agent' => substr((string) request()?->userAgent(), 0, 250),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
