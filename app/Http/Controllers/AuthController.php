<?php

namespace App\Http\Controllers;

use App\Exceptions\LoginGangguanException;
use App\Exceptions\LoginRateLimitException;
use App\Http\Requests\LoginRequest;
use App\Services\Sistem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function __construct(
        private readonly Sistem $sistem,
    ) {}

    /**
     * Show the login page.
     */
    public function create(): Response
    {
        return Inertia::render('HalamanLogin');
    }

    /**
     * Authenticate a user and send them to Halaman Utama.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $username = (string) ($data['username'] ?? '');
        $password = (string) ($data['password'] ?? '');
        $rateLimitKey = sprintf('login:%s|%s', $request->ip(), Str::lower($username));

        try {
            $akun = $this->sistem->login($username, $password, $rateLimitKey);
        } catch (LoginRateLimitException $exception) {
            return $this->loginError($request, $exception->getMessage(), $exception->retryAfter);
        } catch (LoginGangguanException $exception) {
            report($exception);

            return $this->loginError($request, $exception->getMessage());
        }

        if ($akun === null) {
            $validationErrors = $this->sistem->loginValidationErrors();

            if ($validationErrors !== []) {
                return redirect()
                    ->route('login')
                    ->withInput($request->except('password'))
                    ->withErrors($validationErrors);
            }

            return $this->loginError($request, 'Username atau password salah.');
        }

        return redirect()
            ->route('halaman-utama', status: 303)
            ->with('success', "Selamat datang, {$akun->username}.");
    }

    /**
     * Log the current user out and invalidate their session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $this->sistem->logout((int) $request->user()->getKey());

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
