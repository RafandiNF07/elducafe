# RENCANA IMPLEMENTASI — ELDU-SAJI

> Dokumen ini adalah **rencana kerja teknis** untuk membangun sistem web
> **ELDU-SAJI** (EL DU Sistem Aplikasi Kasir dan Jurnal Transaksi) pada EL DU Cafe.
>
> Sumber acuan (urutan prioritas bila terjadi perbedaan):
> 1. `dokumen/TEAM 3 USE CASE SPECIFICATION.pdf`
> 2. `dokumen/TEAM 3 USE CASE SCENARIO REVISI.pdf`
> 3. `dokumen/SISTEM_INFORMASI_MANAJEMEN_OPERASIONAL_DAN_PEMESANAN_PADA_EL_DU (4).pdf`
> 4. `dokumen/TEAM 3 USE CASE DIAGRAM REVISI.pdf`
> 5. `dokumen/README.md` (keputusan teknis) dan `dokumen/COMPACTION.md` (konteks kerja)
>
> Dokumen ini menjabarkan **apa** yang dikerjakan, **kapan**, dan **kapan dianggap
> selesai**. Detail aturan bisnis (BR-01–BR-25), keputusan turunan (DK-01–DK-17),
> model data, dan skenario uji tetap merujuk ke `COMPACTION.md`.
>
> **Catatan repositori:** folder `dokumen/` berisi dokumen internal dan tidak
> disertakan di repositori ini. Salinan lokal tetap diperlukan untuk mengikuti
> rujukan di bawah.

---

## 0. Ringkasan eksekutif

| Aspek | Isi |
|---|---|
| Produk | Sistem informasi manajemen operasional & pemesanan berbasis web untuk kasir EL DU Cafe |
| Pengguna | 2 peran: **Owner** dan **Pegawai** |
| Use case | 6 (login, kelola menu, pesanan, status pembayaran, riwayat, rekapitulasi) |
| Backend | PHP 8.5.12 + Laravel 12 |
| Frontend | React + TypeScript + Tailwind, dihubungkan lewat **Inertia.js** (tanpa REST API terpisah) |
| Database | PostgreSQL 17 (Azure Flexible Server, Burstable B1ms) |
| Cache/Queue | Tanpa Redis — session cookie, rate limit store database |
| Deploy | Docker (FrankenPHP) → Azure App Service Linux B1, image di ACR Basic |
| CI/CD | GitHub Actions + OIDC |
| Durasi | 3 bulan kalender (12 minggu), mengikuti jadwal proposal |
| Anggaran Programmer | ≤ 1 bulan (4 minggu), khusus non-frontend |

### 0.1 Batasan waktu & pembagian kerja (WAJIB dibaca)

Pembagian kerja mengikuti **personel proposal**, dengan batasan waktu baru dari
Programmer:

| Peran | Tanggung jawab | Durasi tersedia |
|---|---|---|
| **Programmer** | **Non-frontend**: backend (controller, service, validator, policy), basis data, logika bisnis, integrasi auth/role, pengujian, Docker, CI/CD, deploy Azure | **≤ 1 bulan (4 minggu)** |
| **Desainer** | **Frontend**: halaman React, komponen, styling Tailwind, UI/UX, alur navigasi | Minggu 5–8 (paralel, tidak membebani anggaran Programmer) |
| **Analis** | Spesifikasi kebutuhan, pemodelan, skenario uji, validasi hasil | Minggu 1–4 & 9–12 |
| **Ketua** | Koordinasi, komunikasi owner, jadwal, serah terima | Sepanjang proyek |

**Implikasi pada rencana:**

1. Seluruh pekerjaan backend + basis data + pengujian + deploy **harus selesai
   dalam 4 minggu**. Frontend disiapkan Desainer secara paralel; Programmer fokus
   ke kontrak API/Inertia (page props, payload request) yang jelas agar keduanya
   bisa jalan bersamaan tanpa saling menunggu.
2. Urutan backend dipadatkan dan **beberapa use case dikerjakan paralel dalam
   sprint** (lihat §6). Prioritas diurutkan berdasarkan ketergantungan data, bukan
   kenyamanan.
3. Untuk muat di 1 bulan, prioritas penyederhanaan **bila waktu mepet**:
   - Frontend "cukup berfungsi" dulu (Desainer); polish UI di akhir.
   - Pengujian diprioritaskan ke flow wajib §5 (basic + exception kritis + akses
     lintas role) terlebih dahulu; sisanya dilengkapi di minggu terakhir.
   - Deploy Azure & CI/CD boleh menggunakan langkah dari `README.md` §9 langsung
     (tanpa otomasi tambahan) sebagai fallback bila waktu habis.
4. Frontend dan backend disepakati **kontrak data** sejak awal (daftar page props,
   shape request/response) agar tidak ada rework.

---

## 1. Ruang lingkup

### 1.1 Yang dibangun (6 use case)

| ID | Use case | Aktor | Halaman utama | Route acuan |
|---|---|---|---|---|
| UC-01 | Melakukan Login | Owner, Pegawai | `/login` | `GET/POST /login`, `POST /logout` |
| UC-02 | Mengelola Data Menu | Owner | `/menus` | `GET /menus`, `POST /menus`, `GET /menus/:id/edit`, `PUT /menus/:id`, `DELETE /menus/:id` |
| UC-03 | Memasukkan Pesanan Pelanggan | Pegawai | `/orders` | `GET /orders`, `POST /orders`, `PATCH /transactions/:id/table` |
| UC-04 | Mengubah Status Pembayaran | Pegawai | `/payments` | `GET /payments`, `PATCH /transactions/:id/payment` |
| UC-05 | Melihat Riwayat Transaksi | Owner, Pegawai | `/transactions` | `GET /transactions`, `GET /transactions/:id` |
| UC-06 | Melihat Rekapitulasi Pendapatan | Owner | `/reports/daily` | `GET /reports/daily` |
| — | Health check (operasional) | Publik | `/health` | `GET /health` |

### 1.2 Yang TIDAK dibangun (batas MVP)

Pendaftaran mandiri, reset password mandiri, self-order pelanggan, integrasi
payment gateway/QR, uang kembalian/closing kasir, stok/resep, reservasi/denah
meja, cetak struk/PDF/Excel, diskon/pajak/promo, multi-cabang, dashboard
analitik lain. *(detail lengkap di `COMPACTION.md` §4.2; daftar backlog opsional
beserta urutan usulannya ada di §7.3)*

### 1.3 Matriks akses

| Use case | Owner | Pegawai |
|---|---:|---:|
| UC-01 Login | Ya | Ya |
| UC-02 Kelola Menu | Ya | Tidak |
| UC-03 Pesanan | Tidak | Ya |
| UC-04 Status Pembayaran | Tidak | Ya |
| UC-05 Riwayat | Ya | Ya |
| UC-06 Rekapitulasi | Ya | Tidak |

Aturan akses wajib:
- Semua route selain `/login` dan `/health` memerlukan sesi.
- Otorisasi diperiksa di **server** pada tiap request; akses lintas role → `403` (bukan sekadar disembunyikan).
- Owner diarahkan ke `/reports/daily`; Pegawai ke `/orders`.
- Logout menghapus sesi dan tidak bisa diulang lewat tombol back.

---

## 2. Keputusan teknis (beku dari README)

| Komponen | Pilihan |
|---|---|
| Backend | PHP 8.5.12, Laravel 12 |
| Frontend | React + TypeScript |
| Adapter UI | Inertia.js (Laravel + React, tanpa REST API terpisah) |
| Styling | Tailwind CSS |
| ORM | Eloquent |
| Validasi | Form Request Laravel |
| Testing | Pest/PHPUnit (+ Laravel Dusk opsional) |
| Runtime frontend | Node.js 26 LTS (hanya untuk build asset) |
| DB | PostgreSQL 17, integer rupiah (tanpa float) |
| Session | Cookie driver |
| Rate limit | Database store |
| Deploy | Docker multi-stage → App Service Linux B1 (custom container), `WEBSITES_PORT=8080` |
| Registry | ACR Basic + managed identity |
| CI/CD | GitHub Actions + OIDC + `azure/webapps-deploy` |
| Monitoring | Application Insights |

> **Catatan penyelarasan:** `README.md` §11 "Struktur proyek" memuat nama file
> `.ts` (`auth_controller.ts`, `routes/web.ts`, `start/kernel.ts`, dll.) yang
> merupakan konvensi AdonisJS/Node, bukan Laravel. Karena stack yang dibekukan
> adalah **Laravel (PHP)**, struktur aktual mengikuti konvensi Laravel:
> `app/Http/Controllers/*.php`, `app/Http/Middleware`, `app/Models/*.php`,
> `app/Services/*.php`, `app/Http/Requests/*.php`, `app/Policies/*.php`,
> `routes/web.php`, `bootstrap/app.php`. Pemetaan tanggung jawab lapisan tetap
> sama seperti §11 (controller → service → model; policy → otorisasi; view → tampilan).

---

## 2.1 Arsitektur aplikasi & aturan lapisan (KEPUTUSAN FINAL)

**Keputusan:** Arsitektur = **Laravel MVC + Service Layer + Form Request + Policy**.
**Bukan** Clean Architecture murni. Alasan lengkap telah dibahas; dirangkum:
domain logic tipis (6 use case CRUD + sedikit kalkulasi), tim berpengalaman
Laravel, dan batasan 1 bulan Programmer. Disiplin lapisan, bukan nama arsitektur,
yang mencegah controller gemuk.

### Alur request

```text
Request
   │
   ▼
Route (routes/web.php)
   │
   ▼
Middleware (auth, role)          ← cek sesi + izin peran; lintas role → 403
   │
   ▼
Controller (tipis)               ← hanya terima request → panggil Service → kirim response
   │
   ├── Form Request (validasi)   ← cek bentuk & isi input, pesan error Indonesia
   ▼
Service (aturan bisnis + transaksi DB)  ← BR-01..BR-25, DB::transaction, atomicity
   │
   ▼
Model Eloquent (relasi + query)  ← akses data, scope, soft delete
   │
   ▼
Response → Inertia → halaman React (tampilan)
```

### Struktur folder final

```text
.
├── app/
│   ├── Http/
│   │   ├── Controllers/         # tipis: request/response + panggil Service
│   │   │   ├── AuthController.php
│   │   │   ├── MenuController.php
│   │   │   ├── OrderController.php
│   │   │   ├── PaymentController.php
│   │   │   ├── TransactionController.php
│   │   │   └── ReportController.php
│   │   ├── Middleware/          # auth + role (EnsureUserHasRole)
│   │   └── Requests/            # Form Request (validasi)
│   │       ├── StoreMenuRequest.php
│   │       ├── UpdateMenuRequest.php
│   │       ├── StoreOrderRequest.php
│   │       └── UpdatePaymentRequest.php
│   ├── Models/                  # Eloquent + relasi + scope
│   │   ├── User.php
│   │   ├── Menu.php             # SoftDeletes
│   │   ├── Transaction.php
│   │   └── TransactionItem.php
│   ├── Services/                # aturan bisnis + transaksi DB
│   │   ├── OrderService.php
│   │   ├── PaymentService.php
│   │   └── ReportService.php
│   └── Policies/                # otorisasi per peran
│       └── TransactionPolicy.php
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
├── resources/js/                # React + TypeScript (frontend, Desainer)
│   ├── layouts/
│   ├── pages/                   # halaman per use case
│   └── components/
├── routes/web.php
├── tests/
│   ├── Feature/                 # via HTTP, pakai RefreshDatabase
│   └── Unit/                    # service & kalkulasi
├── docker/                      # Caddyfile + entrypoint.sh
├── Dockerfile
└── compose.yaml
```

> Catatan: `MenuController`, `OrderController`, dll. adalah satu file per use case.
> Service hanya untuk use case yang memiliki aturan bisnis nyata (pesanan,
> pembayaran, rekap); menu/riwayat yang sederhana cukup controller langsung ke
> model, tetapi **tetap** lewat Form Request dan Policy.

### Aturan lapisan (hukum yang tidak boleh dilanggar)

| Lapisan | BOLEH | DILARANG |
|---|---|---|
| **Controller** | Menerima request, memanggil Service/Model, mengembalikan response/redirect Inertia | Menghitung total, menulis transaksi multi-tabel, menyusun query bisnis kompleks, mengakses `request()` di luar parameter |
| **Form Request** | Memvalidasi bentuk & isi input, memberi pesan error Indonesia | Menulis ke database, memanggil Service, memuat logika bisnis |
| **Service** | Menyimpan aturan bisnis, `DB::transaction`, kalkulasi (subtotal/total/rekap), transisi status | Menyentuh `request()` / `response()`, merender view, akses HTTP |
| **Model** | Relasi, scope query, accessor sederhana, konfigurasi soft delete | Kalkulasi bisnis lintas entitas, transaksi, keputusan otorisasi |
| **Policy** | Keputusan boleh/tidak berdasarkan peran | Logika bisnis, validasi data |
| **View (React)** | Menampilkan page props, memicu form/aksi | Menghitung total, memutuskan status, logika bisnis apa pun |

Ringkasan prinsip: **semua perhitungan uang dan keputusan bisnis terjadi di server
(Service), tidak pernah di browser; akses dicek di Policy/Middleware, bukan
disembunyikan di navigasi.**

---

## 3. Model data minimum

*(detail kolom, tipe, constraint, dan index ada di `COMPACTION.md` §7)*

```text
users (1) ───── (N) transactions            [created_by]
transactions (1) ── (N) transaction_items
menus (1) ────── (N) transaction_items      [menu_id]
```

| Entitas | Data utama | Catatan |
|---|---|---|
| `users` | name, username (unik), password (hash), role | `role IN ('owner','pegawai')` |
| `menus` | name, price, category, `deleted_at` | harga `integer` > 0; `category IN ('Makanan','Minuman')`; soft delete; unique parsial pada name |
| `transactions` | code, table_number, transaction_date, total_amount, payment_status, created_by | `code` dari sequence `TRXnnn`; status default `Belum Lunas` |
| `transaction_items` | transaction_id, menu_id, menu_name, unit_price, quantity, subtotal | snapshot nama & harga; `CHECK (subtotal = unit_price * quantity)` |

Invarian kunci: harga/subtotal/total integer rupiah; `total_amount = Σ subtotal`;
`transaction_date` dari `now() AT TIME ZONE 'Asia/Jakarta'`; kode transaksi dari
sequence PostgreSQL (bukan `max(id)+1`); menu terpakai tidak boleh dihapus permanen.

Sequence kode transaksi:

```sql
CREATE SEQUENCE transaction_code_seq START 1;
-- dalam transaksi:
SELECT 'TRX' || LPAD(nextval('transaction_code_seq')::text, 3, '0');
```

---

## 4. Rencana implementasi bertahap (fase & task)

Setiap fase selesai **beserta pengujiannya** sebelum lanjut ke fase berikutnya.
Nomor fase mengikuti §21 `README.md` dan dipetakan ke jadwal proposal 12 minggu.

> **Tanda tanggung jawab:** 🔵 = Programmer (non-frontend, ≤ 1 bulan),
> 🟢 = Desainer (frontend), 🟡 = Analis, 🟣 = Ketua.

### Fase 0 — Fondasi proyek *(Minggu 1–4, paralel dengan analisis)*

- [x] 🔵 Inisialisasi repo Git di **akar proyek** (`/home/rafa/Kuliah/rplbo`), bukan di `dokumen/`.
- [x] 🔵 Inisialisasi Laravel 12 + Inertia + adapter React + TypeScript (strict) + Tailwind + Vite.
- [x] 🔵 ESLint + Prettier untuk React/TypeScript.
- [x] 🔵 `.env.example` lengkap (tanpa nilai rahasia), `.gitignore`, `.nvmrc` (pin Node 26).
- [x] 🔵 `Dockerfile` multi-stage (FrankenPHP + build asset), `docker/Caddyfile`, `docker/entrypoint.sh`, `compose.yaml` (PostgreSQL lokal), `.dockerignore`.
- [x] 🔵 Route `/health` (cek koneksi DB).
- [ ] 🟡 Dokumen kontrak data (page props & request/response per use case) — acuan bersama 🔵/🟢.
- **Deliverable:** proyek jalan lokal (`composer`, `npm ci`, `npm run dev`), image Docker berhasil dibangun, `/health` OK.

> **Status Fase 0 (14 November 2026):** bagian 🔵 selesai. Versi aktual: Laravel
> 12.72.0, Inertia Laravel 3.7.0, `@inertiajs/react` 3.11.0, React 19.3.1,
> TypeScript 5.9.3 (strict), Vite 7.3.8, Tailwind 4.3.5, Pest 4.7.8, PostgreSQL 17
> (Docker). Verifikasi: `composer test` (4 lulus), `npm run lint`,
> `npm run typecheck`, `npm run build`, image `eldu-saji:local` berjalan, dan
> `/health` mengembalikan `{"status":"ok"}`. Dockerfile menambahkan ekstensi `zip`
> (dibutuhkan Composer) dan `docker/postgres/init.sql` membuat database uji
> `eldu_saji_test`.

### Fase 1 — Skema data *(Minggu 5)*

- [x] 🔵 Migration `users`, `menus`, `transactions`, `transaction_items`.
- [x] 🔵 Constraint `CHECK`: `price > 0`, `quantity > 0`, `subtotal = unit_price*quantity`, `table_number > 0`, `category IN (...)`, `role IN (...)`, `payment_status IN (...)`.
- [x] 🔵 Sequence `transaction_code_seq` + unique index `transactions.code`.
- [x] 🔵 Index: `transactions (transaction_date, payment_status)`, `transaction_items (transaction_id)`, unique parsial `menus (name) WHERE deleted_at IS NULL`.
- [x] 🔵 Model: `User`, `Menu` (SoftDeletes), `Transaction`, `TransactionItem` + relasi.
- [x] 🔵 Seeder: akun Owner & Pegawai (password kuat untuk pengembangan), 63 menu contoh sesuai foto daftar menu EL DU Cafe (makanan, mie/bakso, kopi, non-kopi, dan juice).
- [x] 🔵 Factory untuk testing.
- **Deliverable:** `php artisan migrate --seed` sukses dari DB kosong.

> **Status Fase 1 (14 November 2026):** selesai dan sudah di-merge ke `main`
> (PR #2). Verifikasi: `composer test` 38 lulus, migration + seeder berjalan dari
> database kosong, `/health` dan image Docker terverifikasi. Perubahan lanjutan
> (deskripsi/foto menu dan audit status pembayaran) dikerjakan pada Fase 3 dan
> Fase 5.

### Fase 2 — UC-01 Autentikasi & otorisasi *(Minggu 5–6)*

- [x] 🔵 `POST /login`, `POST /logout`; session cookie driver; regenerasi session setelah login.
- [x] 🔵 Middleware auth + role; redirect per role; route lintas role → `403`.
- [x] 🔵 Rate limit login (database store): 5 percobaan/menit per IP+username.
- [x] 🔵 Pesan error bahasa Indonesia (umum saat gagal: "Username atau password salah"; gangguan: "Proses login tidak dapat dilakukan untuk sementara waktu…").
- [x] 🟢 Halaman login (React): username, password, tombol Login.
- [x] 🔵 Tes: login Owner & Pegawai, field kosong, password salah, gangguan, akses tanpa login, akses lintas role.

> **Status Fase 2 (16 November 2026):** selesai. UC-01 sudah tersedia melalui
> Inertia dengan login berbasis username + role, logout yang menginvalidasi sesi,
> middleware akses server-side, rate limit 5 percobaan/menit per IP+username,
> placeholder halaman tujuan, dan 25 test case (124 assertions) yang berjalan
> pada PostgreSQL.

### Fase 3 — UC-02 Kelola data menu *(Minggu 6–7)*

- [x] 🔵 `GET /menus`, `POST /menus`, `GET /menus/:id/edit`, `PUT /menus/:id`, `DELETE /menus/:id`.
- [x] 🔵 Migration tambahan: `menus.description` (text, nullable) + `menus.image_path` (string, nullable) — lihat K-02/K-03.
- [x] 🔵 Form Request: nama (trim, wajib, unik), harga (integer > 0), kategori (`Makanan`/`Minuman`), deskripsi (opsional, maks. 500), gambar (opsional, jpg/jpeg/png/webp, maks. 2 MB).
- [x] 🔵 Upload gambar ke disk `MENU_IMAGE_DISK` (lokal `public`, produksi `azure`); hapus berkas lama saat gambar diganti; fallback emoji bila `image_path` kosong atau gagal dimuat.
- [x] 🔵 Soft delete + konfirmasi hapus di UI; menu terpakai transaksi tidak bisa dihapus permanen.
- [x] 🟢 UI: daftar menu, form tambah/ubah, tombol Batal, konfirmasi hapus.
- [x] 🔵 Tes: tambah, ubah, hapus, batal tambah/ubah/hapus, field kosong, kategori kosong, gagal simpan/hapus, akses Pegawai ditolak, upload gambar valid/invalid, fallback tanpa gambar.

> **Status Fase 3 (17 November 2026):** selesai dan sudah di-merge ke `main`
> (commit `64f3a1b`). UC-02 tersedia dengan soft delete, upload foto menu ke disk
> `menu_image`, validasi Form Request berbahasa Indonesia, dan pengujian fitur
> pada PostgreSQL. Catatan rinci ada di `FASE_03_UC02_KELOLA_DATA_MENU.md`.

### Fase 4 — UC-03 Pemesanan *(Minggu 7–8)*

- [x] 🔵 `GET /orders`, `POST /orders`, `PATCH /transactions/:id/table`.
- [x] 🔵 Kalkulasi **server-side**: subtotal = harga_satuan × jumlah; total = Σ subtotal (harga dari DB, bukan dari klien).
- [x] 🔵 Status awal `Belum Lunas`; kode transaksi dari sequence; nomor meja wajib (> 0).
- [x] 🔵 Validasi: menu tersedia & belum dihapus, jumlah > 0; snapshot nama & harga saat simpan.
- [x] 🔵 Perubahan nomor meja hanya untuk transaksi tersimpan, tanpa mengubah item/harga/total.
- [x] 🟢 UI kasir: daftar menu, jumlah, nomor meja, total tampil jelas, tombol Simpan/Batal; anti double-submit.
- [x] 🔵 Tes: satu item, banyak item, ubah jumlah, batal, ubah meja, jumlah 0/negatif, menu tak tersedia, meja kosong/0, gagal simpan, snapshot harga.

> **Status Fase 4 (17 November 2026):** selesai. UC-03 sudah tersedia melalui
> Inertia dengan `OrderService` yang memastikan kalkulasi total dilakukan di server
> (mengambil price dari basis data, bukan dari klien), snapshot menu_name/unit_price
> saat transaksi disimpan, dan `DB::transaction` untuk atomisitas. Validasi
> `StoreOrderRequest`/`UpdateTableRequest` dengan pesan error Indonesia, middleware
> auth + role:pegawai, dan 28 test case (92 assertions) yang berjalan pada
> PostgreSQL. Total suite: 114 lulus, 380 assertions.

### Fase 5 — UC-04 Status pembayaran *(Minggu 8)*

- [x] 🔵 `GET /payments`, `PATCH /transactions/:id/payment`.
- [x] 🔵 Daftar transaksi + status; detail; ubah status dengan konfirmasi (K-01).
- [x] 🔵 Transisi **dua arah** `Belum Lunas ↔ Lunas` dengan alasan wajib dan audit `payment_status_histories` (dari, ke, alasan, pelaku, waktu).
- [x] 🔵 Migration `payment_status_histories` + relasi model; simpan riwayat dalam `DB::transaction` yang sama dengan perubahan status.
- [x] 🔵 Tolak perubahan tanpa alasan (minimal 5 karakter) dan tolak perubahan ke status yang sama.
- [x] 🔵 Penanganan kegagalan: status dan baris audit tidak berubah parsial.
- [x] 🟢 UI daftar + detail + modal konfirmasi dengan kolom alasan.
- [x] 🔵 Tes: Belum Lunas→Lunas, Lunas→Belum Lunas, alasan kosong, perubahan ke status yang sama, audit tercatat (dari/ke/alasan/pelaku), gagal simpan tidak parsial, transaksi tidak ditemukan, akses Owner ditolak, status tercermin di riwayat & rekap.

> **Status Fase 5 (18 November 2026):** selesai. UC-04 memakai `PaymentService`
> dengan `lockForUpdate` + `DB::transaction`, audit `payment_status_histories`,
> validasi `UpdatePaymentRequest` (alasan 5–255 karakter), dan halaman
> `Payments.tsx` dengan detail serta modal konfirmasi. 16 test case
> (103 assertions) pada PostgreSQL.

### Fase 6 — UC-05 Riwayat transaksi *(Minggu 8–9)*

- [x] 🔵 `GET /transactions`, `GET /transactions/:id`.
- [x] 🔵 Daftar (tabel) + detail (menu, jumlah, nomor meja, total, status); empty state "Belum terdapat riwayat transaksi".
- [x] 🔵 Baca-saja; filter tanggal opsional (DK-09).
- [x] 🟢 UI daftar + detail + empty state.
- [x] 🔵 Tes: daftar berisi data, detail, kosong, gagal ambil, akses Owner & Pegawai, status terbaru, data tidak berubah saat dibuka.

> **Status Fase 6 (18 November 2026):** selesai. Riwayat menampilkan seluruh
> transaksi dengan pagination 20 baris, filter tanggal opsional yang tidak valid
> diabaikan, detail baca-saja, dan empty state. 14 test case (173 assertions)
> pada PostgreSQL.

### Fase 7 — UC-06 Rekapitulasi pendapatan *(Minggu 9)*

- [x] 🔵 `GET /reports/daily` (hanya Owner).
- [x] 🔵 Agregasi per `transaction_date` hari berjalan WIB; tiga nilai: Total Nilai Transaksi, Total Lunas, Total Belum Lunas.
- [x] 🔵 Zero state: tiga nilai `Rp0` bila belum ada transaksi hari ini.
- [x] 🔵 Label UI sesuai DK-10; format rupiah `Rp15.000` tanpa desimal.
- [x] 🟢 UI kartu/ringkasan tiga nilai + empty state.
- [x] 🔵 Tes: campuran (95.000/70.000/25.000), hanya Lunas, hanya Belum Lunas, kosong, transaksi tanggal lain tidak ikut, gagal ambil, gagal hitung, akses Pegawai ditolak, batas pergantian hari WIB.

> **Status Fase 7 (18 November 2026):** selesai. `ReportService` menghitung
> agregat dengan SQL (`SUM`/`CASE`) pada tanggal WIB hari berjalan; halaman
> `ReportsDaily.tsx` menampilkan tiga kartu dan zero state. 9 test case
> (106 assertions) pada PostgreSQL, termasuk batas pergantian hari WIB.
> Total suite proyek: **159 lulus, 785 assertions**.

### Fase 8 — Pengerasan (hardening) *(Minggu 9–10)*

- [ ] 🔵 Atomicity semua operasi multi-tabel (`DB::transaction`); tidak ada data parsial.
- [ ] 🔵 Constraint DB sebagai pertahanan terakhir (sudah di Fase 1) + idempotensi simpan.
- [ ] 🔵 Konsistensi pesan error & umpan balik sukses/gagal.
- [ ] 🔵 Security headers, CSRF, escaping, no stack trace/query ke pengguna.
- [ ] 🔵 Tes beban ringan: kode transaksi unik saat request bersamaan; pool ≤ 10 koneksi.
- **Deliverable:** seluruh `composer test`, `npm run lint`, `npm run typecheck`, `php artisan test` lulus.

### Fase 9 — Infrastruktur Azure *(Minggu 10–11)*

- [ ] 🔵 Resource group, ACR Basic, App Service plan B1, web app (container), managed identity `AcrPull`.
- [ ] 🔵 PostgreSQL Flexible Server B1ms (PostgreSQL 17, 32 GiB, autogrow, backup 14 hari), database `eldu_saji`.
- [ ] 🔵 Firewall allowlist: outbound IP App Service + IP pengembang (bukan "any Azure service").
- [ ] 🔵 App settings (`WEBSITES_PORT=8080`, `APP_ENV`, `APP_KEY`, `DB_*`, `DB_SSLMODE=require`, `SESSION_DRIVER=cookie`, `CACHE_STORE=database`, `MENU_IMAGE_DISK=azure`), `TZ=Asia/Jakarta`.
- [ ] 🔵 Storage Account (LRS) + container foto menu; kredensial masuk App Settings (`AZURE_STORAGE_NAME`, `AZURE_STORAGE_KEY`, `AZURE_STORAGE_CONTAINER`) — lihat K-03.
- [ ] 🔵 Verifikasi foto menu tetap ada setelah restart/deploy App Service (persistensi Blob).
- [ ] 🔵 HTTPS only + health check `/health`.
- [ ] 🔵 Tags wajib: `project`, `environment`, `owner`, `cost-center`, `managed-by`.
- **Deliverable:** `https://<app>/health` OK, login berfungsi di produksi.

### Fase 10 — CI/CD *(Minggu 11)*

- [ ] 🔵 GitHub Actions OIDC (federated credential), izin minimum `AcrPush` + `Website Contributor`.
- [ ] 🔵 Workflow: lint + typecheck + test (PostgreSQL service container) → docker build → push ACR (tag = commit SHA) → `azure/webapps-deploy`.
- [ ] 🔵 Rollback terdokumentasi (tunjuk tag image commit sebelumnya; `migrate:rollback`).
- **Deliverable:** push ke `main` memicu test & deploy otomatis.

### Fase 11 — Serah terima *(Minggu 12)*

- [ ] 🟣 Panduan penggunaan Owner & Pegawai (data uji, kredensial dev).
- [ ] 🟣 Laporan pelaksanaan + hasil pengujian fungsionalitas.
- [ ] 🟣 Demo; changelog operasional (app settings, firewall, versi image).

---

## 5. Peta pengujian minimum (per use case)

| Use case | Basic | Alt | Exception | Wajib uji (contoh) |
|---|---|---:|---:|---|
| UC-01 | 1 | 0 | 3 | login Owner & Pegawai, field kosong, kredensial salah, gangguan, akses tanpa login, lintas role |
| UC-02 | 3 | 2 | 2 | tambah/ubah/hapus/batal, field kosong, kategori kosong, gagal simpan/hapus, Pegawai ditolak |
| UC-03 | 1 | 3 | 2 | total 40.000→25.000, batal, ubah meja 5→8, jumlah 0, gagal simpan, perhitungan server |
| UC-04 | 2 | 2 | 3 | ubah ke Lunas, balik ke Belum Lunas, batal, belum diterima, alasan kosong, audit tercatat, transaksi tak ada, gagal simpan |
| UC-05 | 1 | 1 | 1 | daftar, detail, kosong, gagal ambil, status terbaru |
| UC-06 | 1 | 1 | 2 | 95.000/70.000/25.000, kosong (3×Rp0), transaksi tanggal lain, gagal ambil/hitung |
| **Total** | **9** | **9** | **13** | PostgreSQL (bukan SQLite), DB uji terpisah, reset via migration+seeder |

---

## 6. Jadwal & milestone (pemetaan ke proposal 12 minggu)

> **Kunci:** semua pekerjaan 🔵 Programmer (non-frontend) dipadatkan ke **Minggu 1–4**
> (sprint backend), sementara 🟢 Desainer mengerjakan frontend paralel di Minggu 5–8.
> Angka fase di bawah adalah target **selesai**, bukan mulai; use case yang datanya
> independen dikerjakan paralel dalam sprint.

| Minggu | 🔵 Programmer (non-frontend) | 🟢 Desainer (frontend) | 🟡/🟣 Lainnya |
|---|---|---|---|
| 1 | Fase 0 fondasi (repo, Laravel+Inertia+TS, Docker, `/health`) | — | Analis: kebutuhan & kontrak data |
| 2 | Fase 1 skema data (migration, constraint, seeder) + mulai Fase 2 auth | — | Analis: validasi kontrak data |
| 3 | Fase 2 auth selesai; Fase 3 menu + Fase 4 pesanan (paralel) | — | Ketua: koordinasi owner |
| 4 | Fase 5 pembayaran + Fase 6 riwayat + Fase 7 rekap; Fase 8 pengerasan | — | Analis: review skenario uji |
| 5 | *Buffer* bugfix backend + pengujian menyeluruh | Fase 2–4 UI (login, menu, kasir) | — |
| 6–7 | *Buffer* (jika mepet: selesaikan tes flow wajib) | Fase 5–6 UI (pembayaran, riwayat) | — |
| 8 | *(opsional)* dampingi integrasi frontend↔backend | Fase 7 UI (rekap) + polish | — |
| 9–10 | *(opsional)* Fase 9 Azure + Fase 10 CI/CD (jika belum di Minggu 1–4) | Uji UI menyeluruh | Programmer+Analis: uji fungsi & perbaikan |
| 11–12 | — | — | Ketua+anggota: serah terima, panduan, laporan, demo |

**Milestone kunci:**
1. **(Akhir Minggu 4)** Seluruh backend + basis data + pengujian inti selesai;
   ke-6 use case berfungsi end-to-end lewat kontrak API/Inertia (frontend
   menyusul).
2. **(Akhir Minggu 8)** Frontend terhubung penuh dengan backend; aplikasi utuh.
3. **(Akhir Minggu 10)** Deploy produksi via HTTPS + `/health` sehat + CI/CD jalan.
4. **(Minggu 12)** Serah terima + dokumentasi + demo.

> **Fallback bila backend mepet dari 4 minggu:** prioritas selesaikan dengan urutan
> Fase 1 → 2 → 4 → 5 → 7 → 3 → 6 (skema data → auth → pesanan → pembayaran →
> rekap → menu → riwayat). Menu dan riwayat adalah CRUD paling sederhana sehingga
> bisa digeser paling akhir bila waktu terbatas, karena tidak menghambat use case lain.

---

## 7. Risiko & keputusan terbuka

Keputusan bisnis yang **belum final** (dari `COMPACTION.md` §13) dan perlu
dikonfirmasi ke owner/pemangku kepentingan sebelum dianggap final. Implementasi
sementara mengikuti DK yang telah dicatat.

### 7.1 Keputusan yang sudah disepakati (14 November 2026)

| ID | Topik | Keputusan | Catatan |
|---|---|---|---|
| K-01 | Pembalikan status pembayaran | **Dua arah dengan audit dan alasan** | `Belum Lunas ↔ Lunas` diizinkan bagi Pegawai dengan konfirmasi, alasan wajib, dan riwayat tersimpan di `payment_status_histories` (dari, ke, alasan, pelaku, waktu). Konsisten dengan proposal §2 butir 3, §3 huruf e, §5 butir iii, dan prototipe. BR-15 dan UC-04 diperbarui; rekap tetap memakai status terbaru (BR-17) dan setiap perubahan dapat ditelusuri. |
| K-02 | Deskripsi & foto menu | **Ditambahkan** sebagai ekstensi di luar proposal | `menus.description` (text, nullable) dan `menus.image_path` (string, nullable). BR-04 tetap terpenuhi karena nama/harga/kategori wajib. |
| K-03 | Penyimpanan foto menu | **Azure Blob Storage** di produksi | Disk `azure`; lokal memakai disk `public` lewat `MENU_IMAGE_DISK`. Butuh Storage Account pada Fase 9. |
| K-04 | Identitas login | **Username + password** | Tidak ada kolom email. |
| K-05 | Tab role di halaman login | **Divalidasi di server** | Tab `owner` hanya menerima akun owner, tab `pegawai` hanya pegawai. Pesan gagal tetap umum. |
| K-06 | "Lupa PIN" | **Tampilan saja, non-aktif** | Tidak ada route reset password di MVP. |
| K-07 | "Ingat perangkat ini" | **Diizinkan** | Memakai `remember_token` yang sudah ada; bukan use case baru. |
| K-08 | Grafik penjualan 7 hari | **Opsional, di luar DoD** | Tidak ada di proposal/UC-06. Bila dikerjakan: agregasi 7 hari + bar CSS tanpa library. |
| K-09 | Waktu transaksi | **Dari `created_at` (WIB)** | `transaction_date` tetap tanggal; tidak perlu kolom jam baru. |
| K-10 | Pembayaran langsung saat pemesanan | **Diizinkan lewat aksi "Simpan & Lunas"** | Transaksi tetap dibuat `Belum Lunas` lalu langsung diubah ke `Lunas` dengan audit dan alasan "Pembayaran diterima saat pemesanan." dalam satu transaksi DB. Default UC-03 tetap `Belum Lunas`. |

> **Catatan konflik dokumen (diselesaikan):** Proposal §2 butir 3, §3 huruf e,
> dan §5 butir iii menyebut pengaturan status menjadi "Lunas" atau "Belum Lunas",
> sedangkan UC-04 hanya mendefinisikan transisi ke `Lunas`. K-01 memutuskan
> transisi **dua arah** dengan audit dan alasan wajib, sehingga proposal dan
> prototipe terpenuhi tanpa kehilangan jejak perubahan.

> **Prioritas acuan:** proposal dan use case specification/scenario adalah acuan
> tertinggi, disusul dokumen instruksi (`README.md`, `COMPACTION.md`, `PLAN.md`).
> K-02, K-03, K-05, K-06, K-07, K-08, dan K-10 adalah ekstensi yang disetujui secara
> sadar, bukan bagian dari dokumen proposal.

### 7.2 Keputusan yang masih terbuka

1. Apakah riwayat difilter per hari secara default atau menampilkan semua? *(DK-09: tampilkan semua + filter opsional)*
2. Apakah kategori menu perlu bisa ditambah Owner, atau tetap dua nilai? *(DK-02: `Makanan`/`Minuman`)*

Fitur yang bersifat opsional (master meja, struk, ekspor, metode pembayaran, dan
lain-lain) dipindahkan ke backlog §7.3 dan tidak menghambat MVP.

### 7.3 Backlog opsional (di luar MVP)

Fitur yang **hanya boleh dikerjakan bila enam use case selesai, DoD terpenuhi,
dan masih ada waktu tersisa**. Semua item memerlukan persetujuan eksplisit
sebelum masuk ruang lingkup, dan tidak boleh dimulai di tengah fase inti.

| ID | Fitur | Nilai | Dampak teknis | Prasyarat |
|---|---|---|---|---|
| B-01 | Reset password mandiri ("Lupa PIN" aktif) | Pengguna dapat memulihkan akses tanpa bantuan manual | Butuh kanal verifikasi; skema belum punya email dan `password_reset_tokens` | Keputusan kanal: reset oleh Owner, email, atau OTP WhatsApp |
| B-02 | Cetak struk | Bukti pembayaran untuk pelanggan | Tampilan print-friendly; PDF bila perlu | Keputusan ukuran kertas dan isi struk |
| B-03 | Metode pembayaran (Tunai/QRIS/Transfer) | Rekap per metode dan dasar rekonsiliasi kas | Kolom `payment_method` + validasi + filter rekap; tetap tanpa payment gateway | Keputusan daftar metode dan nilai default |
| B-04 | Grafik penjualan 7 hari | Tren penjualan untuk Owner | Agregasi 7 hari + bar CSS tanpa library (lihat K-08) | Data transaksi sudah stabil |
| B-05 | Ekspor laporan (CSV/Excel) | Arsip dan analisis di luar aplikasi | Endpoint ekspor + format berkas | Keputusan kolom dan rentang tanggal |
| B-06 | Master meja + deteksi bentrok | Mengurangi salah input nomor meja | Tabel `tables` + relasi + validasi | Keputusan apakah satu meja boleh dipakai bersamaan |
| B-07 | Manajemen pengguna oleh Owner | Owner dapat menambah/menonaktifkan Pegawai | CRUD user terbatas + kebijakan keamanan | Tetap tanpa pendaftaran mandiri |
| B-08 | Pembatalan/void transaksi | Koreksi transaksi yang salah simpan | Status batal + audit + dampak rekap | Keputusan siapa yang boleh dan apakah transaksi batal dihitung |
| B-09 | Diskon, pajak, dan promo | Mendukung harga khusus | Perubahan perhitungan total dan snapshot | Keputusan aturan bisnis dan pembulatan |
| B-10 | Uang kembalian dan closing kasir | Rekonsiliasi kas harian | Modul kas per shift | Keputusan alur tutup kas |
| B-11 | Integrasi payment gateway/QRIS | Pembayaran terverifikasi otomatis | Webhook, idempotensi, kredensial pihak ketiga | Di luar kapasitas 4 minggu programmer |
| B-12 | Multi-cabang | Skala operasional | Scoping cabang di semua tabel | Keputusan model bisnis |

Urutan usulan bila waktu tersisa: **B-03 → B-02 → B-04 → B-01 → B-05**, karena
paling dekat dengan operasional harian dan tidak mengubah inti model data.
B-06 sampai B-12 sebaiknya tidak disentuh dalam siklus ini.

Risiko teknis utama:

| Risiko | Mitigasi |
|---|---|
| **Anggaran Programmer hanya 4 minggu** | Fokus ketat ke backend; frontend Desainer paralel; urutan fallback §6; kontrak data sejak awal |
| Batas koneksi PostgreSQL B1ms (35 user/50 total) | Pool ≤ 10; tanpa Redis; indeks yang tepat |
| B1 tanpa deployment slot (downtime singkat tiap deploy) | Deploy di luar jam sibuk; tag image per commit untuk rollback cepat |
| SSL database Azure gagal verifikasi sertifikat | CA bundle resmi + `ssl.ca`; jangan nonaktifkan verifikasi di produksi |
| Inkonsistensi struktur `.ts` di README §11 | Pakai konvensi Laravel standar (lihat §2 catatan) |

---

## 8. Definition of Done (fitur dianggap selesai)

- [ ] Perilaku sesuai use case specification + scenario terkait.
- [ ] Hak akses role diperiksa di server (lintas role → `403`).
- [ ] Validasi Form Request + pesan error bahasa Indonesia lengkap.
- [ ] Basic, alternative, dan exception flow punya pengujian.
- [ ] Perhitungan uang (integer rupiah) dan total diuji.
- [ ] Tidak ada data parsial saat kegagalan.
- [ ] Tidak ada kredensial/data sensitif di repositori.
- [ ] Tampilan bahasa Indonesia + format rupiah konsisten; label status `Lunas`/`Belum Lunas`.
- [ ] Migration & seeder jalan dari database kosong.
- [ ] `composer test`, `npm run lint`, `npm run typecheck` lulus.
- [ ] Image Docker dibangun & jalan lokal.
- [ ] `/health` sehat; deploy App Service via HTTPS berhasil.
- [ ] Dokumentasi diperbarui bila perilaku berubah; PR direview sebelum merge.

---

## 9. Checklist awal sebelum coding

- [ ] Baca `COMPACTION.md` dan enam use case terkait.
- [ ] Repositori Git di akar proyek.
- [ ] Install Node 26 dan Docker.
- [ ] `npm ci` dan `docker compose up -d db`.
- [ ] Salin `.env.example` → `.env`, isi `APP_KEY`.
- [ ] Migration + seeder; akun Owner/Pegawai dev (password kuat).
- [ ] Zona waktu `Asia/Jakarta`.
- [ ] `composer test`, `npm run lint`, `npm run typecheck`, `php artisan test`.
- [ ] Build image + jalankan container lokal.
- [ ] Siapkan resource Azure (§9 README), konfigurasi OIDC + workflow deploy.
- [ ] Catat keputusan terbuka yang belum disepakati.
