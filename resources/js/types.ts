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

export interface MenuItem {
    id: number;
    name: string;
    price: number;
    category: 'Makanan' | 'Minuman';
    description: string | null;
    image_path: string | null;
    image_url: string | null;
}

export interface OrderItemForm {
    menu_id: number;
    quantity: number;
}

export interface CartItem extends MenuItem {
    quantity: number;
    subtotal: number;
}

export interface TransactionItemDisplay {
    id: number;
    menu_name: string;
    unit_price: number;
    quantity: number;
    subtotal: number;
}

export interface TransactionDisplay {
    id: number;
    code: string;
    table_number: number;
    transaction_date: string;
    total_amount: number;
    payment_status: 'Belum Lunas' | 'Lunas';
    items: TransactionItemDisplay[];
    created_at: string;
}

export interface TransactionItemDisplay {
    id: number;
    menu_name: string;
    unit_price: number;
    quantity: number;
    subtotal: number;
}

export interface TransactionDisplay {
    id: number;
    code: string;
    table_number: number;
    transaction_date: string;
    total_amount: number;
    payment_status: 'Belum Lunas' | 'Lunas';
    created_at: string;
    items: TransactionItemDisplay[];
}

export interface OrdersPageProps extends SharedProps {
    menus: MenuItem[];
    transactions: TransactionDisplay[];
}
