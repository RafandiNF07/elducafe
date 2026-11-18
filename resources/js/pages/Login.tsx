import { Head, useForm } from '@inertiajs/react';
import { ArrowRight, Eye, EyeOff, Lock, User } from 'lucide-react';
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

    const generalError = flash.error ?? errors.role;

    return (
        <>
            <Head title="Masuk | ELDU-SAJI" />

            <div id="login-page">
                <div className="login-header">
                    <img src="/assets/logo-vertical.png" alt="Eldu Saji" className="logo-img-v" />
                    <div className="store-title">ELDU-SAJI Coffee &amp; Eatery</div>
                    <div className="store-sub">Jl. Bangau Sakti, Pekanbaru</div>
                </div>

                <div className="login-card">
                    <div className="role-tabs" role="tablist" aria-label="Pilih peran">
                        {(Object.keys(roleLabels) as Role[]).map((tabRole) => (
                            <button
                                key={tabRole}
                                type="button"
                                role="tab"
                                aria-selected={form.data.role === tabRole}
                                className={`role-tab ${form.data.role === tabRole ? 'active' : ''}`}
                                onClick={() => form.setData('role', tabRole)}
                            >
                                {tabRole === 'pegawai' ? <User size={15} /> : <Lock size={15} />}
                                {roleLabels[tabRole]}
                            </button>
                        ))}
                    </div>

                    {flash.success && (
                        <div className="error-msg" style={{ display: 'block', background: '#F0FDF4', color: '#166534', borderColor: '#BBF7D0', borderLeftColor: '#16A34A' }} role="status">
                            {flash.success}
                        </div>
                    )}

                    {generalError && (
                        <div className="error-msg" style={{ display: 'block' }} role="alert">
                            {generalError}
                        </div>
                    )}

                    <form onSubmit={submit}>
                        <div className="form-group">
                            <div className="label-row">
                                <label htmlFor="username">Username</label>
                                {form.data.role === 'owner' && <span className="badge-access">Akses Penuh</span>}
                            </div>
                            <div className="input-wrap">
                                <User className="input-icon" size={16} />
                                <input
                                    ref={usernameRef}
                                    id="username"
                                    name="username"
                                    type="text"
                                    autoComplete="username"
                                    value={form.data.username}
                                    onChange={(event) => form.setData('username', event.target.value)}
                                    placeholder="Masukkan username"
                                />
                            </div>
                            {errors.username && <p className="field-error">{errors.username}</p>}
                        </div>

                        <div className="form-group">
                            <div className="label-row">
                                <label htmlFor="password">Password</label>
                                <span className="label-hint" aria-disabled="true">Lupa PIN?</span>
                            </div>
                            <div className="input-wrap">
                                <Lock className="input-icon" size={16} />
                                <input
                                    id="password"
                                    name="password"
                                    type={showPassword ? 'text' : 'password'}
                                    autoComplete="current-password"
                                    value={form.data.password}
                                    onChange={(event) => form.setData('password', event.target.value)}
                                    placeholder="Masukkan password"
                                />
                                <button
                                    type="button"
                                    className="eye-btn"
                                    onClick={() => setShowPassword((visible) => !visible)}
                                    aria-label={showPassword ? 'Sembunyikan password' : 'Tampilkan password'}
                                >
                                    {showPassword ? <EyeOff size={16} /> : <Eye size={16} />}
                                </button>
                            </div>
                            {errors.password && <p className="field-error">{errors.password}</p>}
                        </div>

                        <div className="remember-row">
                            <input
                                id="remember"
                                type="checkbox"
                                checked={form.data.remember}
                                onChange={(event) => form.setData('remember', event.target.checked)}
                            />
                            <label htmlFor="remember">Ingat perangkat ini</label>
                        </div>

                        <button type="submit" className="btn-login" disabled={form.processing}>
                            {form.processing ? 'Memproses…' : 'Masuk ke Sistem'}
                            <ArrowRight size={16} strokeWidth={2.5} />
                        </button>
                    </form>
                </div>

                <div className="login-footer-txt">
                    ELDU-SAJI Coffee &amp; Eatery &bull; Jl. Bangau Sakti, Pekanbaru
                </div>
            </div>
        </>
    );
}
