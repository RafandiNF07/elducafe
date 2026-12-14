export type Role = 'owner' | 'pegawai';

export type Peran = 'Owner' | 'Pegawai';

export interface AuthUser {
    id: number;
    idAkun: number;
    name: string;
    username: string;
    role: Role;
    peran: Peran;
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
    idMenu: number;
    id: number;
    nama: string;
    name: string;
    harga: string;
    price: string;
    kategori: 'Makanan' | 'Minuman';
    category: 'Makanan' | 'Minuman';
}

export interface OrderItemForm {
    idMenu: number;
    menu_id: number;
    jumlah: number;
    quantity: number;
}

export interface CartItem extends MenuItem {
    quantity: number;
    jumlah: number;
    subtotal: string;
}

export interface TransactionItemDisplay {
    idDetail: number;
    id: number;
    idTransaksi: string;
    idMenu: number;
    hargaSatuan: string;
    jumlah: number;
    subtotal: string;
    menu_name: string | null;
    nama: string | null;
    unit_price: string;
    quantity: number;
}

export interface TransactionDisplay {
    idTransaksi: string;
    id: string;
    idAkun: number;
    tanggal: string | null;
    noMeja: number;
    totalHarga: string;
    statusPembayaran: 'Belum Lunas' | 'Lunas';
    code: string;
    table_number: number;
    transaction_date: string | null;
    total_amount: string;
    payment_status: 'Belum Lunas' | 'Lunas';
    created_at: string | null;
    creator?: string | null;
    detailTransaksi: TransactionItemDisplay[];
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
    total_amount: string;
    paid_amount: string;
    unpaid_amount: string;
    transaction_count: number;
}

export interface ReportsDailyPageProps extends SharedProps {
    summary: DailySummary | null;
    loadError?: string | null;
}
