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
    created_at: string;
    creator?: string | null;
    items: TransactionItemDisplay[];
}

export interface PaymentHistoryDisplay {
    id: number;
    from_status: 'Belum Lunas' | 'Lunas';
    to_status: 'Belum Lunas' | 'Lunas';
    reason: string;
    changed_by: string | null;
    created_at: string | null;
}

export interface PaymentTransactionDisplay extends TransactionDisplay {
    histories: PaymentHistoryDisplay[];
}

export interface OrdersPageProps extends SharedProps {
    menus: MenuItem[];
    transactions: TransactionDisplay[];
}

export interface PaymentsPageProps extends SharedProps {
    transactions: PaymentTransactionDisplay[];
    loadError?: string | null;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface TransactionPaginator {
    data: TransactionDisplay[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
}

export interface TransactionsPageProps extends SharedProps {
    transactions: TransactionPaginator | null;
    filterDate: string | null;
    selected: TransactionDisplay | null;
    loadError?: string | null;
}

export interface DailySummary {
    date: string;
    total_amount: number;
    paid_amount: number;
    unpaid_amount: number;
    transaction_count: number;
}

export interface ReportsDailyPageProps extends SharedProps {
    summary: DailySummary | null;
    loadError?: string | null;
}
