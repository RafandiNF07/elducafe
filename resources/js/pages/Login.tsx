import { Head, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { LoginForm, LoginProps, Role } from '../types';

const roleLabels: Record<Role, string> = {
    pegawai: 'Pegawai',
    owner: 'Owner',
};

export default function Login({ role = 'pegawai', errors, flash }: LoginProps) {
    const usernameRef = useRef<HTMLInputElement>(null);
    const [showPassword, setShowPassword] = useState(false);
    const form = useForm<LoginForm>({
        role,
        username: '',
        password: '',
        remember: false,
    });

    useEffect(() => {
        usernameRef.current?.focus();
    }, []);

    const submit = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/login');
    };

    return (
        <>
            <Head title="Masuk | ELDU-SAJI" />

            <main className="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-8 sm:px-6 sm:py-10">
                <section className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/60 sm:rounded-3xl sm:p-8">
                    <div className="mb-8">
                        <p className="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-700">
                            EL DU Cafe
                        </p>
                        <h1 className="mt-3 text-3xl font-bold tracking-tight text-slate-950">Masuk ke ELDU-SAJI</h1>
                        <p className="mt-2 text-sm text-slate-500">Kelola operasional kasir dengan lebih rapi.</p>
                    </div>

                    {flash.success && (
                        <p className="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                            {flash.success}
                        </p>
                    )}

                    {flash.error && (
                        <p className="mb-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            {flash.error}
                        </p>
                    )}

                    <div className="mb-6 grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1" role="tablist">
                        {(Object.keys(roleLabels) as Role[]).map((tabRole) => (
                            <button
                                key={tabRole}
                                type="button"
                                role="tab"
                                aria-selected={form.data.role === tabRole}
                                onClick={() => form.setData('role', tabRole)}
                                className={`min-h-11 rounded-lg px-4 py-2.5 text-sm font-semibold transition active:scale-[0.98] ${
                                    form.data.role === tabRole
                                        ? 'bg-white text-emerald-800 shadow-sm'
                                        : 'text-slate-500 hover:text-slate-800'
                                }`}
                            >
                                {roleLabels[tabRole]}
                            </button>
                        ))}
                    </div>

                    <form className="space-y-5" onSubmit={submit}>
                        <div>
                            <label className="mb-2 block text-sm font-semibold text-slate-700" htmlFor="username">
                                Username
                            </label>
                            <input
                                ref={usernameRef}
                                id="username"
                                name="username"
                                type="text"
                                autoComplete="username"
                                value={form.data.username}
                                onChange={(event) => form.setData('username', event.target.value)}
                                className="w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                placeholder="Masukkan username"
                            />
                            {errors.username && <p className="mt-2 text-sm text-red-700">{errors.username}</p>}
                        </div>

                        <div>
                            <label className="mb-2 block text-sm font-semibold text-slate-700" htmlFor="password">
                                Password
                            </label>
                            <div className="relative">
                                <input
                                    id="password"
                                    name="password"
                                    type={showPassword ? 'text' : 'password'}
                                    autoComplete="current-password"
                                    value={form.data.password}
                                    onChange={(event) => form.setData('password', event.target.value)}
                                    className="w-full rounded-xl border border-slate-300 px-4 py-3 pr-20 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-4 focus:ring-emerald-100"
                                    placeholder="Masukkan password"
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword((visible) => !visible)}
                                    className="absolute inset-y-0 right-2 my-auto flex h-11 items-center rounded-lg px-3 text-xs font-semibold text-slate-500 hover:bg-slate-100 hover:text-slate-800 active:bg-slate-200"
                                    aria-label={showPassword ? 'Sembunyikan password' : 'Tampilkan password'}
                                >
                                    {showPassword ? 'Sembunyikan' : 'Tampilkan'}
                                </button>
                            </div>
                            {errors.password && <p className="mt-2 text-sm text-red-700">{errors.password}</p>}
                        </div>

                        <div className="flex items-center justify-between gap-4 text-sm">
                            <label className="flex items-center gap-2 text-slate-600">
                                <input
                                    type="checkbox"
                                    checked={form.data.remember}
                                    onChange={(event) => form.setData('remember', event.target.checked)}
                                    className="size-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                />
                                Ingat perangkat ini
                            </label>
                            <a
                                href="#"
                                aria-disabled="true"
                                onClick={(event) => event.preventDefault()}
                                className="cursor-not-allowed text-slate-400"
                            >
                                Lupa PIN
                            </a>
                        </div>

                        {errors.role && <p className="text-sm text-red-700">{errors.role}</p>}

                        <button
                            type="submit"
                            disabled={form.processing}
                            className="min-h-12 w-full rounded-xl bg-emerald-700 px-4 py-3.5 font-semibold text-white shadow-lg shadow-emerald-700/20 transition hover:bg-emerald-800 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {form.processing ? 'Memproses…' : 'Masuk ke Sistem'}
                        </button>
                    </form>
                </section>
            </main>
        </>
    );
}
