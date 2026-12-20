import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import FlashToast from '../components/FlashToast';
import Icon from '../components/Icon';
import type { LoginForm, LoginProps } from '../types';

const usernameFieldMessages = ['Username wajib diisi.', 'Username maksimal 50 karakter.'];

export default function HalamanLogin({ errors, flash }: LoginProps) {
    const [showPassword, setShowPassword] = useState(false);
    const [dismissedErrors, setDismissedErrors] = useState<Record<string, string> | null>(null);
    const form = useForm<LoginForm>({
        username: '',
        password: '',
    });

    const submit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setDismissedErrors(null);
        form.post('/login');
    };

    const activeErrors = dismissedErrors === errors ? {} : errors;
    const usernameFieldError =
        activeErrors.username && usernameFieldMessages.includes(activeErrors.username)
            ? activeErrors.username
            : null;
    const passwordFieldError = activeErrors.password ?? null;
    const authError =
        activeErrors.username && !usernameFieldError ? activeErrors.username : null;
    const generalError =
        (dismissedErrors === errors ? null : flash.error) ??
        authError ??
        (usernameFieldError || passwordFieldError
            ? 'Lengkapi username dan password terlebih dahulu.'
            : null);

    const usernameInvalid =
        Boolean(usernameFieldError) || Boolean(generalError && !form.data.username.trim());
    const passwordInvalid =
        Boolean(passwordFieldError) || Boolean(generalError && !form.data.password);

    return (
        <>
            <Head title="Masuk | ELDU-SAJI" />

            <main className="login-page page-enter">
                <section className="login-brand">
                    <img src="/assets/eldu-saji-logo.png" alt="Eldu Saji" />
                    <div className="brand-tagline">Setiap Tegukan Punya Cerita</div>
                    <div className="brand-address">Jl. Bangau Sakti, Pekanbaru</div>
                </section>

                <section className="login-panel">
                    <form className="login-card" onSubmit={submit} noValidate>
                        <h1>Masuk ke Sistem</h1>
                        <p>Gunakan akun yang terdaftar. Hak akses mengikuti peran akun Anda.</p>

                        {generalError && (
                            <div className="alert error" role="alert">
                                {generalError}
                            </div>
                        )}

                        <label htmlFor="username">Username</label>
                        <div className={`input-shell ${usernameInvalid ? 'invalid' : ''}`}>
                            <Icon name="user" size={18} />
                            <input
                                id="username"
                                name="username"
                                type="text"
                                autoComplete="username"
                                placeholder="Masukkan username"
                                value={form.data.username}
                                onChange={(event) => {
                                    form.setData('username', event.target.value);
                                    setDismissedErrors(errors);
                                }}
                            />
                        </div>
                        {usernameFieldError && (
                            <span className="field-error">{usernameFieldError}</span>
                        )}

                        <label htmlFor="password">Password</label>
                        <div className={`input-shell ${passwordInvalid ? 'invalid' : ''}`}>
                            <Icon name="lock" size={18} />
                            <input
                                id="password"
                                name="password"
                                type={showPassword ? 'text' : 'password'}
                                autoComplete="current-password"
                                placeholder="Masukkan password"
                                value={form.data.password}
                                onChange={(event) => {
                                    form.setData('password', event.target.value);
                                    setDismissedErrors(errors);
                                }}
                            />
                            <button
                                type="button"
                                className="icon-button"
                                onClick={() => setShowPassword((visible) => !visible)}
                                aria-label={showPassword ? 'Sembunyikan password' : 'Tampilkan password'}
                            >
                                <Icon name={showPassword ? 'eyeOff' : 'eye'} size={18} />
                            </button>
                        </div>
                        {passwordFieldError && (
                            <span className="field-error">{passwordFieldError}</span>
                        )}

                        <button
                            className="primary login-button"
                            type="submit"
                            disabled={form.processing}
                        >
                            {form.processing ? 'Memproses…' : 'Login'}
                        </button>
                    </form>

                    <p className="login-footer">
                        Setiap Tegukan Punya Cerita • Jl. Bangau Sakti, Pekanbaru
                    </p>
                </section>
            </main>

            <FlashToast success={flash.success} error={flash.error} />
        </>
    );
}
