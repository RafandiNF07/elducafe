# Kontrak Data — ELDU-SAJI

**Status:** Draf untuk disepakati Programmer dan Desainer, 14 November 2026.
**Acuan:** proposal, UC-01 specification/scenario, `PLAN.md` §7.1 (K-04–K-07), BR-01–BR-03, BR-16.
**Ruang lingkup dokumen ini:** Fase 2 (UC-01 Autentikasi). Use case lain ditambahkan pada fase masing-masing.

---

## 1. Konvensi umum

| Hal | Ketentuan |
|---|---|
| Halaman Inertia | File `resources/js/pages/<Nama>.tsx`, dirender dengan `Inertia::render('<Nama>', $props)` |
| Nama halaman | Huruf besar di awal, tanpa folder: `Login`, `Menus`, `Orders`, `ReportsDaily` |
| Shared props | `auth.user`, `flash`, `errors` |
| Error validasi | Objek `errors` dengan key nama field, nilai pesan bahasa Indonesia |
| Redirect sukses | `303` ke halaman tujuan (Inertia `router`/`useForm`) |
| Redirect gagal | `302` kembali ke form, pesan di `errors` |
| Uang | Integer rupiah; tampilan `Rp15.000` tanpa desimal |
| Tanggal | `YYYY-MM-DD` |
| Waktu | ISO 8601 dengan offset WIB, mis. `2026-11-14T11:20:00+07:00` |
| Role | `owner` atau `pegawai` |
| CSRF | Ditangani otomatis oleh Inertia + Laravel |

---

## 2. Shared props

Dikirim oleh `app/Http/Middleware/HandleInertiaRequests.php` pada semua halaman.

```json
{
  "auth": {
    "user": {
      "id": 1,
      "name": "Owner EL DU Cafe",
      "username": "owner",
      "role": "owner"
    }
  },
  "flash": {
    "success": "Selamat datang, Owner EL DU Cafe.",
    "error": null
  },
  "errors": {}
}
```

| Prop | Tipe | Keterangan |
|---|---|---|
| `auth.user` | `AuthUser \| null` | `null` saat belum login |
| `flash.success` | `string \| null` | Pesan sukses sekali tampil |
| `flash.error` | `string \| null` | Pesan gagal umum sekali tampil |
| `errors` | `Record<string, string>` | Disediakan otomatis oleh Inertia |

`password` dan `remember_token` tidak pernah dikirim ke frontend.

---

## 3. UC-01 — Login

### 3.1 Route

| Method | Path | Name | Middleware | Respons |
|---|---|---|---|---|
| `GET` | `/login` | `login` | `guest` | Inertia `Login` |
| `POST` | `/login` | `login.attempt` | `guest` | Redirect sukses / kembali dengan `errors` |
| `POST` | `/logout` | `logout` | `auth` | Redirect `/login` |

Pengguna yang sudah login dan membuka `/login` diarahkan ke halaman sesuai role.

### 3.2 `GET /login`

Props halaman:

| Prop | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `auth.user` | `null` | ya | Selalu `null` karena middleware `guest` |
| `flash` | objek | ya | Lihat §2 |
| `errors` | objek | ya | Hasil percobaan sebelumnya, jika ada |
| `role` | `'owner' \| 'pegawai'` | tidak | Preselect tab dari query `?role=owner`; default `pegawai` |

Elemen UI yang disepakati:

- Dua tab: **Pegawai** (default) dan **Owner**.
- Field **Username** (bukan Email), **Password**, checkbox **Ingat perangkat ini**.
- Tombol **Masuk ke Sistem**.
- Tautan **Lupa PIN** tampil tetapi **non-aktif** (tanpa route, `aria-disabled="true"`).
- Tombol mata untuk menampilkan/menyembunyikan password (UI saja).

### 3.3 `POST /login` — request

```json
{
  "role": "owner",
  "username": "owner",
  "password": "••••••••",
  "remember": true
}
```

| Field | Tipe | Wajib | Aturan |
|---|---|---|---|
| `role` | string | ya | Salah satu `owner` atau `pegawai` |
| `username` | string | ya | Di-`trim`, maksimal 50 karakter |
| `password` | string | ya | Tidak di-`trim` |
| `remember` | boolean | tidak | Default `false` |

Pesan validasi:

| Field | Aturan | Pesan |
|---|---|---|
| `role` | required | "Pilih role terlebih dahulu." |
| `role` | in | "Role tidak valid." |
| `username` | required | "Username wajib diisi." |
| `username` | max | "Username maksimal 50 karakter." |
| `password` | required | "Password wajib diisi." |

### 3.4 Perilaku server

1. Periksa rate limit: kunci `login:{ip}|{username}` (username di-lowercase), maksimal **5 percobaan per menit**.
2. Cari pengguna berdasarkan `username`.
3. Verifikasi password.
4. Pastikan `user.role` sama dengan `role` dari tab.
5. `Auth::login($user, $remember)` lalu `session()->regenerate()`.
6. Kosongkan penghitung rate limit dan redirect sesuai role.

Langkah 2–4 yang gagal memakai **pesan yang sama** ("Username atau password salah.") agar tidak membocorkan username atau role.

Jika terjadi exception (mis. database tidak tersedia), tangkap dan tampilkan pesan gangguan; jangan bocorkan detail teknis.

### 3.5 Respons

| Kondisi | HTTP | Tujuan | Pesan |
|---|---|---|---|
| Sukses, role `owner` | `303` | `/reports/daily` | `flash.success`: "Selamat datang, {name}." |
| Sukses, role `pegawai` | `303` | `/orders` | `flash.success`: "Selamat datang, {name}." |
| Validasi gagal | `302` | kembali ke `/login` | `errors` per field |
| Kredensial atau role salah | `302` | kembali ke `/login` | `errors.username`: "Username atau password salah." |
| Rate limit tercapai | `302` | kembali ke `/login` | `errors.username`: "Terlalu banyak percobaan. Coba lagi dalam 1 menit." + header `Retry-After` |
| Gangguan sistem | `302` | kembali ke `/login` | `errors.username`: "Proses login tidak dapat dilakukan untuk sementara waktu…" |

Rate limit sengaja dikembalikan sebagai error form (bukan halaman 429 mentah) agar pesannya bisa ditampilkan di UI yang sama. Nilai `Retry-After` dalam detik.

### 3.6 Logout

`POST /logout`:

1. `Auth::logout()`.
2. `session()->invalidate()` dan `session()->regenerateToken()`.
3. Redirect ke `/login` dengan `flash.success`: "Anda telah keluar."

Setelah logout, tombol back browser tidak boleh menampilkan halaman terproteksi.

### 3.7 Tipe TypeScript

Disarankan di `resources/js/types.ts`:

```ts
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
```

### 3.8 State UI

- Tombol submit dinonaktifkan dan menampilkan status loading selama `processing` (anti double-submit).
- Pesan error tampil di bawah field terkait; error umum tampil di atas tombol.
- Tab role mengirim nilai `role` pada form; mengganti tab tidak menghapus username/password yang sudah diketik.
- Fokus otomatis ke field username saat halaman dibuka.

---

## 4. Halaman placeholder Fase 2

Dibuat sekarang agar redirect login tidak berubah lagi di fase berikutnya.

| Path | Name | Role | Halaman |
|---|---|---|---|
| `/reports/daily` | `reports.daily` | owner | `ReportsDaily.tsx` |
| `/menus` | `menus.index` | owner | `Menus.tsx` |
| `/orders` | `orders.index` | pegawai | `Orders.tsx` |

Halaman tujuan pertama setelah login: **Owner → `/reports/daily`**, **Pegawai → `/orders`**.

Props: `auth.user` dan `flash` saja. Isi sementara: judul halaman, keterangan "Halaman ini akan diisi pada Fase X", tautan navigasi dasar sesuai role, dan tombol **Keluar**.

Akses lintas role ditolak `403`. URL dan nama route tidak berubah saat isi halaman dikerjakan pada Fase 3, 4, dan 7.

---

## 5. Matriks akses Fase 2

| Path | Tamu | Owner | Pegawai |
|---|---:|---:|---:|
| `/login` (GET/POST) | ya | redirect | redirect |
| `/logout` | redirect | ya | ya |
| `/menus` | redirect | ya | `403` |
| `/reports/daily` | redirect | ya | `403` |
| `/orders` | redirect | `403` | ya |

"redirect" berarti diarahkan ke `/login` (tamu) atau ke halaman role-nya (pengguna login).

---

## 6. Checklist kesepakatan

- [ ] Label memakai **Username**, bukan "Email / Username".
- [ ] "Lupa PIN" tampil non-aktif, tanpa route.
- [ ] Tab default **Pegawai**; tab aktif dikirim sebagai field `role`.
- [ ] Owner diarahkan ke `/reports/daily`, Pegawai ke `/orders`.
- [ ] Pesan error sesuai tabel §3.5.
- [ ] Halaman placeholder `/menus`, `/reports/daily`, `/orders` disetujui.
- [ ] Setuju rate limit ditampilkan sebagai error form, bukan halaman 429.

---

## 7. Riwayat perubahan

| Tanggal | Perubahan |
|---|---|
| 14 November 2026 | Draf awal untuk Fase 2 (UC-01) |
| 17 November 2026 | Menambahkan kontrak UC-03 (Fase 4) |

---

## 8. UC-03 — Memasukkan Pesanan Pelanggan (Fase 4)

### 8.1 Route

| Method | Path | Name | Middleware | Respons |
|---|---|---|---|---|
| `GET` | `/orders` | `orders.index` | `auth`, `role:pegawai` | Inertia `Orders` |
| `POST` | `/orders` | `orders.store` | `auth`, `role:pegawai` | Redirect sukses / kembali dengan `errors` |
| `PATCH` | `/transactions/{transaction}/table` | `orders.updateTable` | `auth`, `role:pegawai` | Redirect sukses / kembali dengan `errors` |

Akses lintas role ditolak `403`; akses tanpa sesi diarahkan ke `/login`.

### 8.2 `GET /orders`

Props halaman:

| Prop | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `menus` | `MenuItem[]` | ya | Menu aktif (belum soft delete), urut kategori lalu nama |
| `transactions` | `TransactionDisplay[]` | ya | Transaksi hari berjalan WIB, `id` menurun, maks. 50 |

`TransactionDisplay` berisi `id`, `code`, `table_number`, `transaction_date` (`YYYY-MM-DD`), `total_amount`, `payment_status`, `created_at` (ISO 8601), dan `items` (daftar `TransactionItemDisplay`).

Elemen UI: nomor meja, daftar menu dengan pengubah jumlah (+/−), total, tombol **Simpan Pesanan** dan **Batal**; daftar transaksi hari ini dengan aksi **Ubah** nomor meja.

### 8.3 `POST /orders` — request

```json
{
  "table_number": 5,
  "items": [
    { "menu_id": 1, "quantity": 2 },
    { "menu_id": 2, "quantity": 1 }
  ]
}
```

| Field | Tipe | Wajib | Aturan |
|---|---|---|---|
| `table_number` | integer | ya | > 0 |
| `items` | array | ya | minimal 1 elemen |
| `items.*.menu_id` | integer | ya | ada di `menus` dan belum dihapus |
| `items.*.quantity` | integer | ya | > 0 |

Perhitungan **seluruhnya di server**: `subtotal = unit_price × quantity`, `total = Σ subtotal`, dengan `unit_price` diambil dari basis data. Harga dari klien diabaikan.

Pesan validasi: "Nomor meja wajib diisi.", "Nomor meja harus lebih dari nol.", "Pesanan harus memiliki minimal satu item.", "Menu wajib dipilih.", "Menu tidak ditemukan.", "Jumlah wajib diisi.", "Jumlah harus lebih dari nol."

### 8.4 Perilaku server

1. `StoreOrderRequest` memvalidasi bentuk dan isi input.
2. `OrderService::createOrder` membuka `DB::transaction`:
   - mengambil menu per `menu_id` (query Eloquent, otomatis mengecualikan soft delete);
   - menghitung subtotal/total;
   - membuat `Transaction` dengan `payment_status = Belum Lunas`, `transaction_date` dari `now('Asia/Jakarta')`, `code` dari sequence `transaction_code_seq`;
   - membuat `TransactionItem` dengan snapshot `menu_name` dan `unit_price`.
3. Kegagalan apa pun (menu tak tersedia, galat DB) menggelindingkan transaksi: tidak ada transaksi parsial.
4. Redirect `303` ke `orders.index` dengan `flash.success`: "Pesanan berhasil disimpan."

### 8.5 Respons

| Kondisi | HTTP | Tujuan | Pesan |
|---|---|---|---|
| Sukses | `303` | `/orders` | `flash.success`: "Pesanan berhasil disimpan." |
| Validasi gagal | `302` | kembali ke `/orders` | `errors` per field |
| Menu tak tersedia | `302` | kembali ke `/orders` | `errors.items`: "Menu tidak tersedia atau sudah dihapus." |
| Gangguan sistem | `302` | kembali ke `/orders` | `errors.items`: "Pesanan tidak dapat disimpan untuk sementara waktu…" |
| Owner mengakses | `403` | — | — |

### 8.6 `PATCH /transactions/{transaction}/table` — request

```json
{ "table_number": 8 }
```

| Field | Tipe | Wajib | Aturan |
|---|---|---|---|
| `table_number` | integer | ya | > 0 |

Hanya `table_number` yang berubah; item, harga, dan total tidak disentuh. Sukses → `303` ke `/orders` dengan `flash.success`: "Nomor meja berhasil diperbarui."

### 8.7 Tipe TypeScript

```ts
export interface MenuItem {
    id: number;
    name: string;
    price: number;
    category: 'Makanan' | 'Minuman';
    description: string | null;
    image_path: string | null;
    image_url: string | null;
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
```

### 8.8 State UI

- Tombol **Simpan Pesanan** dinonaktifkan selama `form.processing` atau keranjang kosong (anti double-submit).
- Tombol **Batal** mengosongkan keranjang tanpa mengirim request.
- Total ditampilkan `Rp15.000` (tanpa desimal) dan dihitung di klien hanya untuk pratinjau; nilai resmi tetap dari server.
- Ubah nomor meja: klik **Ubah**, isi nomor baru, **Simpan**/**Batal**.

