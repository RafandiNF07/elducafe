<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AuthController extends Controller
{
    /**
     * Show the login page.
     */
    public function create(Request $request): Response
    {
        $requestedRole = $request->query('role');
        $role = in_array($requestedRole, [User::ROLE_OWNER, User::ROLE_PEGAWAI], true)
            ? $requestedRole
            : User::ROLE_PEGAWAI;

        return Inertia::render('Login', [
            'role' => $role,
        ]);
    }

    /**
     * Authenticate a user and send them to the first page for their role.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $username = $request->string('username')->toString();
        $rateLimitKey = sprintf('login:%s|%s', $request->ip(), Str::lower($username));

        try {
            if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
                return $this->loginError(
                    $request,
                    'Terlalu banyak percobaan. Coba lagi dalam 1 menit.',
                    RateLimiter::availableIn($rateLimitKey),
                );
            }

            $user = User::query()->where('username', $username)->first();

            if ($user === null
                || ! Hash::check($request->string('password')->toString(), $user->password)
                || $user->role !== $request->string('role')->toString()) {
                RateLimiter::hit($rateLimitKey, 60);

                return $this->loginError($request, 'Username atau password salah.');
            }

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();
            RateLimiter::clear($rateLimitKey);

            $destination = $user->isOwner() ? 'reports.daily' : 'orders.index';

            return redirect()
                ->route($destination, status: 303)
                ->with('success', "Selamat datang, {$user->name}.");
        } catch (Throwable $exception) {
            report($exception);

            return $this->loginError(
                $request,
                'Proses login tidak dapat dilakukan untuk sementara waktu…',
            );
        }
    }

    /**
     * Log the current user out and invalidate their session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah keluar.');
    }

    /**
     * Return a consistent form error for failed login attempts.
     */
    private function loginError(Request $request, string $message, ?int $retryAfter = null): RedirectResponse
    {
        $response = redirect()
            ->route('login')
            ->withInput($request->except('password'))
            ->withErrors(['username' => $message]);

        if ($retryAfter !== null) {
            $response->header('Retry-After', (string) max(1, $retryAfter));
        }

        return $response;
    }
}
