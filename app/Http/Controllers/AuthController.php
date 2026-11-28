<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\RoleAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        $demoAccounts = [];
        if (app()->isLocal() && config('service_hardware.demo_mode')) {
            $demoAccounts = User::query()
                ->whereIn('role', RoleAccess::ALL_ROLES)
                ->where('email', 'like', '%@demo.test')
                ->where('is_active', true)
                ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'teknisi' THEN 2 WHEN 'satker' THEN 3 ELSE 4 END")
                ->get(['id', 'name', 'username', 'role', 'email', 'nrp_nip'])
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'username' => $u->username,
                    'role' => $u->role,
                    'role_label' => config('service_hardware.roles.'.$u->role, $u->role),
                ]);
        }

        return Inertia::render('Auth/Login', [
            'demoAccounts' => $demoAccounts,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identity' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ], [
            'identity.required' => 'Username, email, atau NRP/NIP wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $identity = trim($credentials['identity']);
        $user = User::query()
            ->where(function ($q) use ($identity): void {
                $q->where('username', $identity)
                    ->orWhere('email', $identity)
                    ->orWhere('nrp_nip', $identity);
            })
            ->where('is_active', true)
            ->first();

        if (! $user || ! Auth::attempt(['email' => $user->email, 'password' => $credentials['password']], (bool) ($credentials['remember'] ?? false))) {
            throw ValidationException::withMessages([
                'identity' => 'Username, email, NRP/NIP, atau kata sandi salah.',
            ]);
        }

        $request->session()->regenerate();

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'login',
            'model_type' => 'User',
            'model_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->intended(RoleAccess::defaultHomeFor($user->role));
    }

    public function demoLogin(Request $request): RedirectResponse
    {
        if (! (app()->isLocal() && config('service_hardware.demo_mode'))) {
            abort(403, 'Mode demo tidak aktif pada lingkungan ini.');
        }

        $validated = $request->validate([
            'role' => ['required', 'string', 'in:admin,teknisi,satker'],
        ]);

        $user = User::query()
            ->where('role', $validated['role'])
            ->where('email', 'like', '%@demo.test')
            ->where('is_active', true)
            ->firstOrFail();

        Auth::login($user, true);
        $request->session()->regenerate();

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'demo_login',
            'model_type' => 'User',
            'model_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect(RoleAccess::defaultHomeFor($user->role));
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        if ($userId) {
            AuditLog::create([
                'user_id' => $userId,
                'action' => 'logout',
                'model_type' => 'User',
                'model_id' => $userId,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
