<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Activity log for the super admin: who did what, when.
 * Reads the same table App\Support\AuditLogger writes to.
 */
class AdminActivityController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->get('search'));

        $query = Activity::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                    ->orWhere('user_role', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhere('client_name', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $activities = $query->latest()->paginate(20)->withQueryString();

        $stats = [
            'total' => Activity::count(),
            'today' => Activity::whereDate('created_at', now(config('app.local_timezone'))->toDateString())->count(),
            'admins' => Activity::whereIn('user_role', ['admin', 'super_admin'])->count(),
            'providers' => Activity::where('user_role', 'provider')->count(),
        ];

        return view('admin.activity.index', compact('activities', 'stats', 'search'));
    }
}
