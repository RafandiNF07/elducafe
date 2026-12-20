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

export type LoginProps = SharedProps;

export interface LoginForm {
    username: string;
    password: string;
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

export interface OrderTransactionSummary extends TransactionSummary {
    detailTransaksi?: TransactionItemDisplay[];
    items?: TransactionItemDisplay[];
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

export interface TransactionSummary {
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
}

export interface TransactionDisplay extends TransactionSummary {
    detailTransaksi: TransactionItemDisplay[];
    items: TransactionItemDisplay[];
}

export interface OrdersPageProps extends SharedProps {
    menus: MenuItem[];
    transactions: OrderTransactionSummary[];
    selected?: TransactionDisplay | null;
}

export interface PaymentsPageProps extends SharedProps {
    transactions: TransactionSummary[];
    selected: TransactionDisplay | null;
    search?: string;
    searchError?: string | null;
    loadError?: string | null;
}

export interface TransactionsPageProps extends SharedProps {
    transactions: TransactionSummary[] | null;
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

export interface ReportTransaction {
    idTransaksi: string;
    noMeja: number;
    totalHarga: string;
    statusPembayaran: 'Belum Lunas' | 'Lunas';
}

export interface ReportsDailyPageProps extends SharedProps {
    summary: DailySummary | null;
    transactions: ReportTransaction[];
    loadError?: string | null;
}
