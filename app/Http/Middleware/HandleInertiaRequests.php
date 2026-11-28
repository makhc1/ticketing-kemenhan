<?php

namespace App\Http\Middleware;

use App\Models\AppNotification;
use App\Models\WarehouseDisbursement;
use App\Support\RoleAccess;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user()?->loadMissing('unit');
        $pendingWarehouseCount = ($user && $user->isAdmin())
            ? WarehouseDisbursement::pending()->count()
            : 0;

        return [
            ...parent::share($request),
            'appName' => config('app.name', 'Aplikasi Manajemen Servis Hardware'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'nrp_nip' => $user->nrp_nip,
                    'role' => $user->role,
                    'role_label' => config('service_hardware.roles.'.$user->role, $user->role),
                    'unit_id' => $user->unit_id,
                    'unit_name' => $user->unit?->name,
                ] : null,
                'permissions' => $user ? RoleAccess::permissionsFor($user->role) : [],
                'navigation' => $user ? RoleAccess::navigationFor($user->role, $pendingWarehouseCount) : [],
            ],
            'pendingWarehouseCount' => $pendingWarehouseCount,
            'notifications' => $user ? [
                'unread_count' => AppNotification::where('user_id', $user->id)->whereNull('read_at')->count(),
                'recent' => AppNotification::where('user_id', $user->id)
                    ->latest()
                    ->limit(5)
                    ->get()
                    ->map(fn (AppNotification $n) => [
                        'id' => $n->id,
                        'title' => $n->title,
                        'body' => $n->body,
                        'action_url' => $n->action_url,
                        'read_at' => $n->read_at?->toIso8601String(),
                        'created_at_human' => $n->created_at?->locale('id')->diffForHumans(),
                    ]),
            ] : ['unread_count' => 0, 'recent' => []],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'features' => [
                'demo_mode' => app()->isLocal() && config('service_hardware.demo_mode'),
                'two_factor_enabled' => config('service_hardware.two_factor_enabled'),
            ],
        ];
    }
}
