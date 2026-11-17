export type Role = 'owner' | 'pegawai';

export interface AuthUser {
    id: number;
    name: string;
    username: string;
    role: Role;
}

export interface SharedProps {
    auth: { user: AuthUser | null };
    flash: { success: string | null; error: string | null };
    errors: Record<string, string>;
}

export interface LoginProps extends SharedProps {
    role?: Role;
}

export interface LoginForm {
    role: Role;
    username: string;
    password: string;
    remember: boolean;
}
