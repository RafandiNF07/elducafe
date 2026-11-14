# COMPACTION — ELDU-SAJI

Ringkasan hasil ekstraksi dokumen proyek **Sistem Informasi Manajemen Operasional
dan Pemesanan pada EL DU Cafe Berbasis Web**. Dokumen ini menjadi konteks kerja
utama. Aturan pengerjaan, infrastruktur, dan definition of done ada di
[`README.md`](./README.md).

> **Cara membaca:** bagian yang berasal langsung dari dokumen sumber ditandai
> sebagai **Fakta sumber**. Bagian yang merupakan turunan, usulan model, atau
> keputusan proyek ditandai **Turunan/Keputusan**. Jangan menganggap keputusan
> turunan sebagai requirement resmi dari EL DU Cafe tanpa konfirmasi.

---

## 0. Dokumen sumber

| Kode | Berkas | Isi yang diekstrak |
|---|---|---|
| SRC-01 | `SISTEM_INFORMASI_MANAJEMEN_OPERASIONAL_DAN_PEMESANAN_PADA_EL_DU (4).pdf` | Proposal: latar belakang, tujuan, ruang lingkup, keluaran, jadwal, personel, biaya |
| SRC-02 | `TEAM 3 USE CASE DIAGRAM REVISI.pdf` | Diagram aktor dan use case, berlabel "VERSI 1" |
| SRC-03 | `TEAM 3 USE CASE SPECIFICATION.pdf` | Spesifikasi formal enam use case |
| SRC-04 | `TEAM 3 USE CASE SCENARIO REVISI.pdf` | Skenario basic, alternative, dan exception |

Identitas use case `UC-01` sampai `UC-06` adalah penomoran proyek untuk
memudahkan rujukan; dokumen sumber tidak memakai nomor tersebut.

---

## 1. Fakta proyek

| Item | Nilai | Sumber |
|---|---|---|
| Nama sistem | ELDU-SAJI (EL DU Sistem Aplikasi Kasir dan Jurnal Transaksi) | SRC-01 |
| Jenis | Sistem informasi manajemen operasional dan pemesanan berbasis web | SRC-01 |
| Organisasi | EL DU Cafe | SRC-01 |
| Alamat | Jl. Bangau Sakti No. 99, Simpang Baru, Kecamatan Tampan, Kota Pekanbaru, Riau 28292 | SRC-01 |
| Pengguna | Owner dan Pegawai | SRC-01, SRC-03 |
| Durasi proyek | 3 bulan kalender (minggu 1–12) | SRC-01 |
| Total biaya proposal | Rp24.000.000 (biaya personil) | SRC-01 |
| Ketua | Muhammad Shidiq (12450114508) | SRC-01 |
| Analis | Nazhiva Syauqi Ayera (12450122088) | SRC-01 |
| Desainer | Mutia Putri Elvira (12450121541) | SRC-01 |
| Programmer | Rafandi Nova Fitra (12450111114) | SRC-01 |

### 1.1 Jadwal proposal

| Minggu | Kegiatan | Penanggung jawab |
|---|---|---|
| 1–4 | Koordinasi awal dan pembagian peran | Ketua tim dan seluruh anggota |
| 1–4 | Pengumpulan data dan analisis kebutuhan | Analis |
| 1–4 | Rancangan proses kerja dan alur data | Analis |
| 5–8 | Perancangan UI/UX dan arsitektur basis data | Desainer |
| 5–8 | Pengembangan kode aplikasi web | Programmer |
| 9–12 | Pengujian fungsionalitas dan perbaikan | Programmer dan Analis |
| 9–12 | Pendampingan operasional dan laporan akhir | Ketua tim dan seluruh anggota |

### 1.2 Keluaran yang dijanjikan

1. Aplikasi web ELDU-SAJI untuk pencatatan pesanan, transaksi, validasi
   pembayaran, dan laporan pendapatan harian.
2. Dokumen spesifikasi kebutuhan dan analisis sistem.
3. Panduan penggunaan aplikasi bagi Owner dan Pegawai.
4. Laporan pelaksanaan proyek yang memuat hasil pengujian fungsionalitas.

---

## 2. Latar belakang masalah

**Fakta sumber (SRC-01):**

- Pencatatan dan pengolahan data penjualan sebelumnya memakai Microsoft Excel.
- Pegawai membutuhkan pemahaman khusus untuk mengoperasikan Excel, sementara
  Owner terbatas waktu untuk memberi pelatihan langsung.
- Pesanan pelanggan terkadang berpindah meja sehingga pegawai sulit memastikan
  kesesuaian pesanan.
- Saat ramai, pegawai dapat lupa mencatat pesanan atau kebingungan menangani
  beberapa pesanan sekaligus.
- Pembayaran QR sering belum terkonfirmasi karena pelanggan lupa menekan tombol
  konfirmasi pada aplikasi pembayaran.
- Pembayaran tunai masih dihitung dan direkap manual di Excel, sehingga rawan
  kesalahan dan lambat diperiksa.
- Owner menginginkan sistem kasir terpusat yang mencatat pesanan secara rapi,
  terstruktur, dan memudahkan pengelolaan antrean serta nomor meja.

**Masalah inti yang harus diselesaikan sistem:**

1. Pencatatan pesanan yang mudah dan tidak mudah hilang.
2. Kesesuaian pesanan dengan nomor meja, termasuk saat pelanggan pindah meja.
3. Pencatatan transaksi dan status pembayaran yang konsisten.
4. Rekapitulasi pendapatan harian otomatis bagi Owner.
5. Pengelolaan menu yang terpusat.

---

## 3. Maksud, tujuan, dan sasaran

**Maksud (SRC-01):** mendigitalisasi dan mengintegrasikan kegiatan operasional
EL DU Cafe, khususnya pencatatan pesanan di kasir, pengelolaan menu, transaksi
penjualan, validasi pembayaran, dan laporan rekapitulasi pendapatan harian.

**Tujuan (SRC-01):**

1. Membangun sistem web dengan pembatasan hak akses yang jelas antara Owner dan
   Pegawai.
2. Menyediakan modul pengelolaan menu makanan/minuman dan antarmuka kasir untuk
   memasukkan pesanan pelanggan secara manual.
3. Merekam transaksi penjualan ke basis data secara terstruktur, dengan status
   pembayaran `Lunas` atau `Belum Lunas` serta riwayat transaksi berbentuk tabel.
4. Menghasilkan rekapitulasi total pendapatan harian otomatis untuk Owner.

**Sasaran pengguna:** Owner dan Pegawai EL DU Cafe.

---

## 4. Ruang lingkup

### 4.1 Termasuk

**Fakta sumber (SRC-01):**

- Login dengan dua peran: Owner dan Pegawai.
- Penyimpanan, penampilan, dan pengelolaan data menu makanan serta minuman.
- Antarmuka kasir untuk memasukkan pesanan pelanggan secara manual.
- Perekaman transaksi penjualan ke basis data setelah pesanan selesai.
- Pengubahan status pembayaran menjadi `Lunas` atau `Belum Lunas`.
- Riwayat seluruh transaksi dalam bentuk tabel data.
- Penjumlahan total pendapatan harian otomatis sebagai laporan rekapitulasi
  sederhana untuk Owner.

**Turunan:** enam use case pada SRC-03 merupakan rincian operasional dari
lingkup di atas dan menjadi batas implementasi MVP.

### 4.2 Tidak termasuk (tidak dijelaskan sebagai fitur)

- Pendaftaran akun mandiri, reset kata sandi mandiri, atau manajemen pengguna
  oleh Owner.
- Aplikasi atau akun khusus pelanggan.
- Pemesanan mandiri oleh pelanggan (self-order) melalui perangkat pelanggan.
- Integrasi payment gateway, pembuatan QR pembayaran, atau verifikasi otomatis
  pembayaran.
- Perhitungan uang kembalian, kas awal/akhir, atau closing kasir.
- Manajemen stok bahan baku, resep, atau inventory.
- Reservasi meja, denah meja, atau status ketersediaan meja.
- Cetak struk, printer thermal, atau laporan bentuk PDF/Excel.
- Diskon, pajak, service charge, atau promo.
- Multi-cabang, multi-outlet, atau multi-tenant.
- Dasbor analitik selain rekapitulasi harian.

Poin-poin di atas adalah batas ruang lingkup berdasarkan dokumen. Jika ingin
ditambahkan, diperlukan perubahan requirement, bukan dianggap pekerjaan implisit.

---

## 5. Aktor dan hak akses

### 5.1 Aktor

| Aktor | Deskripsi | Sumber |
|---|---|---|
| Owner | Pemilik EL DU Cafe; mengelola menu, memantau riwayat, dan melihat rekapitulasi | SRC-01, SRC-03 |
| Pegawai | Petugas kasir; memasukkan pesanan, mengubah nomor meja, memperbarui status pembayaran, dan melihat riwayat | SRC-01, SRC-03 |

Tidak ada aktor lain pada SRC-02 maupun SRC-03.

### 5.2 Matriks akses

| Use case | Owner | Pegawai | Dasar |
|---|---:|---:|---|
| UC-01 Melakukan Login | Ya | Ya | SRC-03: "Owner dan Pegawai" |
| UC-02 Mengelola Data Menu | Ya | Tidak | SRC-03: constraint Owner |
| UC-03 Memasukkan Pesanan Pelanggan | Tidak | Ya | SRC-03: constraint Pegawai |
| UC-04 Mengubah Status Pembayaran | Tidak | Ya | SRC-03: constraint Pegawai |
| UC-05 Melihat Riwayat Transaksi | Ya | Ya | SRC-03: "Owner dan Pegawai" |
| UC-06 Melihat Rekapitulasi Pendapatan | Ya | Tidak | SRC-03: hanya Owner |

**Aturan akses turunan:**

- Semua route selain login memerlukan sesi aktif.
- Otorisasi diperiksa di server pada setiap request.
- Pengguna yang tidak berwenang ditolak; tidak cukup hanya menyembunyikan menu.
- Setelah login, Owner diarahkan ke area Owner dan Pegawai ke area Pegawai.
- Logout menghapus sesi.

---

## 6. Peta use case dan diagram

**Fakta sumber (SRC-02):**

- Diagram memuat sistem boundary `ELDU-SAJI` berwarna biru.
- Dua aktor: `Owner` di kiri dan `Pegawai` di kanan.
- Use case di dalam boundary:
  1. Melakukan login
  2. Mengelola data menu
  3. Memasukkan pesanan pelanggan
  4. Mengubah status pembayaran
  5. Melihat riwayat transaksi
  6. Melihat rekapitulasi pendapatan
- Terdapat panah `<<Include>>` dari lima use case lain menuju
  `Melakukan login`, yang secara fungsional berarti setiap fitur memerlukan
  login.
- Owner terhubung ke login, pengelolaan menu, rekapitulasi, dan riwayat.
- Pegawai terhubung ke login, pemesanan, status pembayaran, dan riwayat.
- Judul diagram: **USE CASE DIAGRAM — VERSI 1**.

**Catatan:** arah panah `<<Include>>` pada gambar tidak mengikuti konvensi UML
yang umum (biasanya use case utama meng-include login, bukan sebaliknya).
Yang diambil sebagai requirement adalah maknanya: login wajib sebelum fitur.
Label "VERSI 1" menandakan diagram ini adalah versi pertama, bukan final.

### 6.1 Peta use case proyek

| ID | Use case | Aktor | Halaman utama |
|---|---|---|---|
| UC-01 | Melakukan Login | Owner, Pegawai | `/login` |
| UC-02 | Mengelola Data Menu | Owner | `/menus` |
| UC-03 | Memasukkan Pesanan Pelanggan | Pegawai | `/orders` |
| UC-04 | Mengubah Status Pembayaran | Pegawai | `/payments` |
| UC-05 | Melihat Riwayat Transaksi | Owner, Pegawai | `/transactions` |
| UC-06 | Melihat Rekapitulasi Pendapatan | Owner | `/reports/daily` |

---

## 7. Model data

**Turunan:** SRC-01 menyebut pengelolaan menu, transaksi, riwayat, dan
rekapitulasi, tetapi tidak memberikan skema basis data. Model berikut adalah
usulan minimum yang mencakup seluruh kebutuhan use case, dinyatakan untuk
**PostgreSQL 17** dan Eloquent ORM Laravel.

### 7.1 Entitas

#### `users`

| Kolom | Tipe PostgreSQL | Aturan |
|---|---|---|
| `id` | `bigserial`, PK | auto increment |
| `name` | `varchar(100)` | wajib |
| `username` | `varchar(50)` | wajib, unik |
| `password` | `varchar(255)` | hash, wajib |
| `role` | `varchar(10)` + `CHECK (role IN ('owner','pegawai'))` | wajib |
| `created_at`, `updated_at` | `timestamptz` | standar |

#### `menus`

| Kolom | Tipe PostgreSQL | Aturan |
|---|---|---|
| `id` | `bigserial`, PK | auto increment |
| `name` | `varchar(100)` | wajib, unik (keputusan) |
| `price` | `integer` + `CHECK (price > 0)` | wajib, rupiah |
| `category` | `varchar(10)` + `CHECK (category IN ('Makanan','Minuman'))` | wajib |
| `deleted_at` | `timestamptz` null | soft delete |
| `created_at`, `updated_at` | `timestamptz` | standar |

#### `transactions`

| Kolom | Tipe PostgreSQL | Aturan |
|---|---|---|
| `id` | `bigserial`, PK | auto increment |
| `code` | `varchar(20)` | unik, dibuat server dari sequence, mis. `TRX001` |
| `table_number` | `integer` + `CHECK (table_number > 0)` | wajib |
| `transaction_date` | `date` | tanggal WIB saat transaksi dibuat |
| `total_amount` | `bigint` + `CHECK (total_amount > 0)` | jumlah seluruh subtotal |
| `payment_status` | `varchar(20)` + `CHECK (payment_status IN ('Belum Lunas','Lunas'))` | default `Belum Lunas` |
| `created_by` | `bigint`, FK `users.id` | Pegawai pembuat |
| `created_at`, `updated_at` | `timestamptz` | standar |

#### `transaction_items`

| Kolom | Tipe PostgreSQL | Aturan |
|---|---|---|
| `id` | `bigserial`, PK | auto increment |
| `transaction_id` | `bigint`, FK `transactions.id` | `ON DELETE CASCADE` |
| `menu_id` | `bigint`, FK `menus.id` | referensi menu |
| `menu_name` | `varchar(100)` | snapshot nama saat transaksi |
| `unit_price` | `integer` + `CHECK (unit_price > 0)` | snapshot harga saat transaksi |
| `quantity` | `integer` + `CHECK (quantity > 0)` | > 0 |
| `subtotal` | `bigint` + `CHECK (subtotal = unit_price * quantity)` | `unit_price × quantity` |

Catatan PostgreSQL:

- `bigint` dipakai untuk ID dan agregat karena `SUM(integer)` menghasilkan
  `bigint`.
- `transaction_date` bertipe `date` dan diisi dari `now() AT TIME ZONE
  'Asia/Jakarta'`, bukan `CURRENT_DATE` yang mengikuti zona sesi.
- Tidak memakai tipe `enum` PostgreSQL agar perubahan nilai tidak memerlukan
  `ALTER TYPE`; gunakan `varchar` + `CHECK`.
- Index yang disarankan: `transactions (transaction_date, payment_status)`,
  `transactions (code)` unik, `menus (name)` unik parsial untuk baris yang belum
  dihapus, dan `transaction_items (transaction_id)`.
- Untuk soft delete, unique parsial: `CREATE UNIQUE INDEX ... ON menus (name)
  WHERE deleted_at IS NULL`.

### 7.2 Relasi

```text
users (1) ──── (N) transactions        [created_by]
transactions (1) ──── (N) transaction_items
menus (1) ──── (N) transaction_items   [menu_id]
```

### 7.3 Invarian data

- `menu.price > 0`.
- `transaction_items.quantity > 0`.
- `transaction_items.subtotal = unit_price × quantity`.
- `transactions.total_amount = Σ transaction_items.subtotal`.
- `transactions.payment_status` diawali `Belum Lunas`.
- `transactions.code` unik dan tidak dipakai ulang.
- `transactions.transaction_date` dihitung dari `now() AT TIME ZONE 'Asia/Jakarta'`.
- Menu yang sudah direferensikan transaksi tidak boleh dihapus permanen.
- Nama dan harga pada item adalah snapshot; perubahan menu tidak mengubah
  riwayat.
- Semua nilai uang berupa bilangan bulat rupiah, tanpa desimal.
- Constraint `CHECK` menegakkan aturan harga, jumlah, subtotal, nomor meja, dan
  status pembayaran di level basis data.

### 7.4 Contoh data

| Entitas | Contoh |
|---|---|
| Menu | Nasi Goreng, Rp15.000, Makanan |
| Menu | Es Teh, Rp5.000, Minuman |
| Menu | Mie Goreng, Rp17.000, Makanan |
| Transaksi | TRX001, meja 5, Rp40.000, Belum Lunas |
| Item TRX001 | Nasi Goreng ×2 = Rp30.000; Es Teh ×2 = Rp10.000 |
| Transaksi | TRX002, meja 5, Rp25.000, Belum Lunas |
| Item TRX002 | Nasi Goreng ×1 = Rp15.000; Es Teh ×2 = Rp10.000 |

### 7.5 Data yang tidak dibuat

Tidak ada tabel pelanggan, meja, kategori terpisah, metode pembayaran, stok,
diskon, pajak, atau cabang. Kategori menu cukup dibatasi dengan `CHECK` karena
hanya `Makanan` dan `Minuman` yang disebut.

---

## 8. Aturan bisnis

### 8.1 Fakta dan aturan eksplisit dari dokumen

| ID | Aturan | Sumber |
|---|---|---|
| BR-01 | Login diperlukan sebelum menggunakan fitur. | SRC-03 UC-01 |
| BR-02 | Hanya ada dua peran: Owner dan Pegawai. | SRC-01, SRC-03 |
| BR-03 | Hak akses fitur dibedakan menurut peran. | SRC-01, SRC-03 |
| BR-04 | Menu wajib memiliki nama, harga, dan kategori. | SRC-03 UC-02 |
| BR-05 | Penghapusan menu harus dikonfirmasi Owner. | SRC-03 UC-02 |
| BR-06 | Jumlah pesanan harus lebih dari nol. | SRC-03 UC-03 |
| BR-07 | Pesanan wajib memiliki nomor meja. | SRC-03 UC-03 |
| BR-08 | Total harga dihitung dari harga menu yang tersimpan. | SRC-03 UC-03 |
| BR-09 | Transaksi baru otomatis berstatus `Belum Lunas`. | SRC-03 UC-03 |
| BR-10 | Nomor meja hanya dapat diubah pada pesanan yang sudah tersimpan. | SRC-03 UC-03 |
| BR-11 | Perubahan nomor meja tidak mengubah rincian menu dan total. | SRC-04 UC-03 A3 |
| BR-12 | Status pembayaran hanya diubah pada transaksi tersimpan. | SRC-03 UC-04 |
| BR-13 | Status menjadi `Lunas` hanya setelah pembayaran diterima dan dikonfirmasi. | SRC-03 UC-04 |
| BR-14 | Transaksi yang belum dibayar tetap `Belum Lunas`. | SRC-03 UC-04 |
| BR-15 | Riwayat transaksi bersifat baca-saja. | SRC-03 UC-05 |
| BR-16 | Riwayat memakai status pembayaran terbaru yang tersimpan. | SRC-03 UC-05 |
| BR-17 | Rekapitulasi hanya untuk Owner. | SRC-03 UC-06 |
| BR-18 | Rekapitulasi memakai tanggal transaksi hari berjalan. | SRC-03 UC-06 |
| BR-19 | Total nilai transaksi mencakup transaksi `Lunas` dan `Belum Lunas`. | SRC-03 UC-06 |
| BR-20 | Total `Lunas` hanya dari transaksi berstatus `Lunas`. | SRC-03 UC-06 |
| BR-21 | Total `Belum Lunas` hanya dari transaksi berstatus `Belum Lunas`. | SRC-03 UC-06 |
| BR-22 | Bila tidak ada transaksi hari ini, ketiga nilai rekapitulasi Rp0. | SRC-03 UC-06 A1 |
| BR-23 | Kegagalan simpan tidak boleh membuat data transaksi baru. | SRC-03 UC-03 E2 |
| BR-24 | Kegagalan ubah status mempertahankan status sebelumnya. | SRC-03 UC-04 E2 |
| BR-25 | Kegagalan simpan/ubah/hapus menu mempertahankan data sebelumnya. | SRC-03 UC-02 E2 |

### 8.2 Keputusan implementasi turunan

Keputusan berikut tidak tertulis eksplisit di sumber, tetapi dipilih agar
implementasi konsisten. Semuanya boleh ditinjau ulang bila tim/owner memberi
keputusan berbeda.

| ID | Keputusan | Alasan |
|---|---|---|
| DK-01 | Harga menu > 0 dan bilangan bulat rupiah. | Mencegah harga nol/negatif dan galat pembulatan. |
| DK-02 | Kategori menu dibatasi `Makanan` dan `Minuman`. | Keduanya satu-satunya kategori yang disebut. |
| DK-03 | Nama menu unik. | Mencegah duplikasi membingungkan kasir. |
| DK-04 | Menu memakai soft delete. | Menjaga integritas riwayat transaksi. |
| DK-05 | Nomor meja berupa bilangan bulat positif, tanpa master meja. | Dokumen hanya menyebut nomor meja pada transaksi. |
| DK-06 | Kode transaksi dibuat server dari sequence PostgreSQL dengan format `TRX` + nomor urut, unik. | Contoh dokumen memakai `TRX001`, `TRX002`, `TRX003`; sequence menghindari duplikasi saat request bersamaan. |
| DK-07 | Transisi status pembayaran satu arah `Belum Lunas` → `Lunas`. | Skenario hanya mendefinisikan arah ini; pembalikan belum dinyatakan. |
| DK-08 | Rekapitulasi "hari berjalan" memakai zona waktu Asia/Jakarta. | Organisasi berada di Pekanbaru, WIB. |
| DK-09 | Riwayat menampilkan seluruh transaksi, dengan tanggal sebagai informasi; filter tanggal opsional. | Spesifikasi menyebut "seluruh transaksi", sedangkan skenario kosong menyebut "hari tersebut". |
| DK-10 | Label rekapitulasi memakai "Total Nilai Transaksi", bukan "pendapatan". | Total mencakup transaksi yang belum lunas. |
| DK-11 | Harga disimpan sebagai `integer` rupiah; total dan subtotal sebagai `bigint` rupiah. | Menghindari floating point; `SUM(integer)` di PostgreSQL menghasilkan `bigint`. |
| DK-12 | Menu yang dipilih harus ada dan belum dihapus saat transaksi dibuat. | Menjaga validitas transaksi. |
| DK-13 | Tidak ada fitur mengubah atau menghapus transaksi selain nomor meja dan status pembayaran. | Tidak ada use case untuk itu. |
| DK-14 | Kata sandi contoh `12345` hanya untuk pengujian. | Terlalu lemah untuk produksi. |
| DK-15 | Stack: PHP 8.5.12, Laravel 12, Inertia.js, React, TypeScript, Tailwind CSS, PostgreSQL 17. | Sesuai keputusan proyek; MVC dan fitur auth/validasi/ORM terpadu. |
| DK-16 | Tanpa Redis: session driver cookie dan rate limit store database. | Menghindari komponen tambahan; beban kafe rendah dan satu instance. |
| DK-17 | Deploy: container Docker di Azure App Service Linux B1, image di ACR, PostgreSQL Flexible Server B1ms public access + allowlist IP. | Node 26 tidak diasumsikan tersedia sebagai runtime bawaan; biaya terkendali. |

---

## 9. Rincian use case

### UC-01 — Melakukan Login

**Aktor:** Owner, Pegawai. **Sumber:** SRC-03 UC-01, SRC-04 UC-01.

**Tujuan:** pengguna masuk ke sistem dan memperoleh hak akses sesuai peran.

**Pre-condition:**

1. Pengguna memiliki akun terdaftar.
2. Sistem dapat diakses.

**Pemicu:** pengguna membuka aplikasi dan ingin masuk.

**Basic flow:**

1. Pengguna membuka aplikasi ELDU-SAJI.
2. Sistem menampilkan halaman login dengan kolom username dan password.
3. Pengguna memasukkan username dan password.
4. Pengguna menekan tombol Login.
5. Sistem memeriksa kelengkapan data; jika kosong → E1.
6. Sistem mencocokkan kredensial; jika salah → E2.
7. Sistem mengidentifikasi peran; jika gangguan → E3.
8. Sistem memberikan hak akses sesuai peran.
9. Sistem menampilkan halaman utama.

**Exception flow:**

- **E1 — Username/password belum diisi.** Sistem mendeteksi kolom kosong,
  menampilkan pesan agar dilengkapi, pengguna melengkapi dan menekan Login
  kembali, lalu proses berlanjut.
- **E2 — Username/password tidak sesuai.** Sistem menampilkan pesan bahwa
  username atau password salah; pengguna memasukkan ulang kredensial benar.
- **E3 — Sistem mengalami gangguan.** Sistem menampilkan pesan bahwa login
  tidak dapat dilakukan sementara; pengguna menunggu dan mencoba lagi.

**Post-condition:**

1. Pengguna berhasil masuk.
2. Halaman utama ditampilkan sesuai hak akses.

**Constraint:**

1. Akun harus terdaftar.
2. Username dan password harus sesuai.
3. Login wajib sebelum memakai fitur.
4. Sistem membedakan hak akses Owner dan Pegawai.
5. Fitur hanya dapat diakses sesuai peran.

**Catatan skenario:** SRC-04 hanya mencontohkan Owner dengan password `12345`.
Spesifikasi menyatakan Pegawai juga dapat login, sehingga kedua peran wajib
diuji. Contoh kredensial tidak boleh dipakai di produksi.

**Pengujian minimum:** login Owner berhasil, login Pegawai berhasil, field
kosong, password salah, gangguan sistem, akses fitur tanpa login, akses lintas
role.

---

### UC-02 — Mengelola Data Menu

**Aktor:** Owner. **Sumber:** SRC-03 UC-02, SRC-04 UC-02.

**Tujuan:** menambah, mengubah, dan menghapus menu makanan/minuman.

**Pre-condition:**

1. Owner sudah login.
2. Sistem dapat diakses.

**Pemicu:** Owner membuka fitur pengelolaan data menu.

**Basic flow:**

1. Owner membuka fitur pengelolaan menu.
2. Sistem menampilkan daftar menu tersimpan.
3. Owner memilih tambah, ubah, atau hapus.
4. **Tambah:** sistem menampilkan formulir; Owner mengisi nama, harga,
   kategori; jika tidak lengkap → E1; Owner menyimpan; jika gagal → E2.
5. **Ubah:** sistem menampilkan data menu; Owner mengubah informasi; jika tidak
   lengkap → E1; Owner menyimpan; jika gagal → E2.
6. **Hapus:** sistem menampilkan konfirmasi; Owner mengonfirmasi; jika gagal →
   E2.
7. Sistem menyimpan perubahan dan menampilkan daftar menu terbaru.

**Alternative flow:**

- **A1 — Batal tambah/ubah.** Owner menekan Batal sebelum menyimpan; sistem
  tidak menyimpan perubahan dan menampilkan daftar menu sebelumnya. Contoh:
  Mie Goreng Rp17.000 batal ditambahkan; Nasi Goreng yang diubah dari Rp15.000
  menjadi Rp18.000 tetap Rp15.000.
- **A2 — Batal hapus.** Owner menekan Batal pada konfirmasi; data menu tetap
  ada. Contoh: Es Teh Rp5.000 tetap tersimpan.

**Exception flow:**

- **E1 — Informasi menu belum lengkap.** Sistem mendeteksi field wajib kosong,
  menampilkan pesan, Owner melengkapi, lalu menyimpan kembali.
- **E2 — Data menu gagal disimpan/dihapus.** Sistem menampilkan pesan gagal,
  mempertahankan data sebelumnya, dan Owner dapat mencoba lagi.

**Post-condition:**

1. Data menu berhasil ditambah, diubah, atau dihapus.
2. Daftar menu terbaru ditampilkan.
3. Jika dibatalkan, data tetap seperti sebelumnya.

**Constraint:**

1. Harus login sebagai Owner.
2. Data menu mengikuti format yang ditentukan sistem.
3. Informasi wajib harus lengkap.
4. Penghapusan harus dikonfirmasi.

**Contoh dari skenario:**

- Tambah Nasi Goreng, Rp15.000, Makanan.
- Ubah harga Nasi Goreng Rp15.000 → Rp18.000; nama dan kategori tetap.
- Hapus Es Teh Rp5.000, Minuman, setelah konfirmasi.
- Tambah Mie Goreng Rp17.000, Makanan; batal → tidak tersimpan.
- Tambah Mie Goreng tanpa kategori → ditolak sampai kategori diisi.

**Pengujian minimum:** tambah, ubah, hapus, batal tambah, batal ubah, batal
hapus, field kosong, kategori kosong, gagal simpan, gagal hapus, akses Pegawai
ditolak, menu terhapus tidak muncul untuk transaksi baru.

---

### UC-03 — Memasukkan Pesanan Pelanggan

**Aktor:** Pegawai. **Sumber:** SRC-03 UC-03, SRC-04 UC-03.

**Tujuan:** mencatat pesanan pelanggan sebagai transaksi baru.

**Pre-condition:**

1. Pegawai sudah login.
2. Data menu tersedia.

**Pemicu:** Pegawai menerima pesanan dan membuka fitur pemesanan.

**Basic flow:**

1. Pegawai membuka fitur pemesanan.
2. Sistem menampilkan daftar menu tersedia.
3. Pegawai memilih menu yang dipesan.
4. Pegawai memasukkan jumlah setiap menu.
5. Pegawai memasukkan nomor meja.
6. Sistem memeriksa ketersediaan menu dan validitas jumlah; jika tidak valid →
   E1.
7. Sistem menghitung subtotal = harga × jumlah.
8. Sistem menghitung dan menampilkan total seluruh pesanan.
9. Pegawai memeriksa rincian, nomor meja, dan total.
10. Pegawai menekan Simpan Pesanan; jika gagal → E2.
11. Sistem menyimpan transaksi baru dengan status `Belum Lunas`.
12. Sistem menampilkan informasi berhasil.

**Alternative flow:**

- **A1 — Pelanggan mengubah pesanan sebelum disimpan.** Pegawai menyesuaikan
  menu/jumlah; sistem menghitung ulang subtotal dan total; pesanan disimpan
  dengan nilai baru.
- **A2 — Pegawai membatalkan pesanan sebelum disimpan.** Sistem tidak membuat
  transaksi baru dan kembali ke halaman pemesanan.
- **A3 — Pegawai mengubah nomor meja setelah transaksi tersimpan.** Pegawai
  membuka transaksi, mengubah nomor meja, menyimpan; sistem memperbarui nomor
  meja tanpa mengubah item dan total.

**Exception flow:**

- **E1 — Menu tidak tersedia atau jumlah tidak valid.** Sistem menampilkan
  kesalahan; Pegawai memperbaiki; sistem memeriksa ulang dan melanjutkan.
- **E2 — Transaksi gagal disimpan.** Sistem menampilkan pesan gagal, tidak
  membuat transaksi baru, dan Pegawai dapat mencoba lagi.

**Post-condition:**

1. Pesanan tersimpan sebagai transaksi baru.
2. Nomor meja tersimpan bersama pesanan.
3. Status awal `Belum Lunas`.
4. Informasi transaksi berhasil ditampilkan.
5. Jika nomor meja diubah, nomor terbaru tersimpan.

**Constraint:**

1. Harus login sebagai Pegawai.
2. Total bergantung pada harga menu tersimpan.
3. Jumlah pesanan > 0.
4. Pesanan wajib memiliki nomor meja.
5. Transaksi baru otomatis `Belum Lunas`.
6. Perubahan nomor meja hanya untuk pesanan tersimpan.

**Contoh dari skenario:**

- Meja 5, 2 Nasi Goreng @Rp15.000 + 2 Es Teh @Rp5.000 = Rp40.000; tersimpan
  sebagai TRX001, status `Belum Lunas`.
- Sebelum simpan, jumlah Nasi Goreng diubah dari 2 menjadi 1; total menjadi
  Rp25.000; tersimpan sebagai TRX002.
- Sebelum simpan, pesanan dibatalkan; tidak ada transaksi baru.
- Setelah TRX001 tersimpan, pelanggan pindah dari meja 5 ke meja 8; nomor meja
  diperbarui, total tetap Rp40.000.
- Jumlah 0 ditolak; jumlah diperbaiki menjadi 2; subtotal Rp30.000.
- Gangguan saat menyimpan TRX001: transaksi tidak tercatat; percobaan ulang
  dapat berhasil.

**Pengujian minimum:** satu item, banyak item, ubah jumlah, batal, ubah meja,
jumlah nol, jumlah negatif, menu tidak tersedia, nomor meja kosong/nol, gagal
simpan, perhitungan server, akses Owner ditolak, snapshot harga saat menu
berubah setelah transaksi.

---

### UC-04 — Mengubah Status Pembayaran

**Aktor:** Pegawai. **Sumber:** SRC-03 UC-04, SRC-04 UC-04.

**Tujuan:** memperbarui status pembayaran transaksi setelah pembayaran diterima
dan dikonfirmasi.

**Pre-condition:**

1. Pegawai sudah login.
2. Terdapat transaksi tersimpan.

**Pemicu:** Pegawai memeriksa pembayaran dan membuka fitur status pembayaran.

**Basic flow:**

1. Pegawai membuka fitur pengelolaan status pembayaran.
2. Sistem menampilkan daftar transaksi dan statusnya.
3. Pegawai memilih transaksi; jika tidak ditemukan → E1.
4. Sistem menampilkan detail transaksi.
5. Pegawai memeriksa apakah pembayaran telah diterima.
6. Jika belum diterima/belum dikonfirmasi → A1.
7. Jika sudah diterima, Pegawai memilih status `Lunas`.
8. Pegawai menyimpan; jika gagal → E2.
9. Sistem memperbarui status menjadi `Lunas`.
10. Sistem menampilkan informasi berhasil.

**Alternative flow:**

- **A1 — Pembayaran belum diterima/belum dikonfirmasi.** Status tetap
  `Belum Lunas`; Pegawai kembali ke daftar tanpa perubahan.
- **A2 — Pegawai membatalkan perubahan.** Sistem mempertahankan status
  sebelumnya.

**Exception flow:**

- **E1 — Transaksi tidak ditemukan.** Sistem menampilkan pesan; Pegawai kembali
  ke daftar dan memilih transaksi lain.
- **E2 — Perubahan status gagal disimpan.** Sistem menampilkan pesan gagal,
  mempertahankan status sebelumnya, dan Pegawai dapat mencoba lagi.

**Post-condition:**

1. Status menjadi `Lunas` bila pembayaran diterima dan dikonfirmasi.
2. Status tetap `Belum Lunas` bila belum diterima/dikonfirmasi.
3. Status terbaru tersimpan.

**Constraint:**

1. Harus login sebagai Pegawai.
2. Hanya transaksi tersimpan yang dapat diubah.
3. `Lunas` hanya setelah pembayaran diterima dan dikonfirmasi.
4. Transaksi belum dibayar tetap `Belum Lunas`.
5. Status tersimpan menjadi acuan riwayat dan rekapitulasi.

**Contoh dari skenario:**

- TRX001 Rp40.000, meja 8, `Belum Lunas` → diperiksa → `Lunas`.
- TRX002 Rp25.000, meja 5, pembayaran belum diterima → tetap `Belum Lunas`.
- TRX002 dipilih diubah ke `Lunas`, lalu dibatalkan sebelum simpan → tetap
  `Belum Lunas`.
- TRX003 tidak ada → pesan transaksi tidak ditemukan.
- Gangguan saat menyimpan TRX001 → status tetap `Belum Lunas`; percobaan ulang
  dapat berhasil.

**Catatan:** SRC-03 dan SRC-04 hanya mendefinisikan perubahan ke `Lunas`.
Pembalikan `Lunas` → `Belum Lunas` tidak dijelaskan. DK-07 memilih transisi
satu arah untuk MVP; ini perlu dikonfirmasi bila bisnis membutuhkan koreksi
status.

**Pengujian minimum:** ubah ke Lunas, batal, transaksi tidak ditemukan, gagal
simpan, transaksi tetap `Belum Lunas`, akses Owner ditolak, perubahan status
tercermin di riwayat dan rekapitulasi.

---

### UC-05 — Melihat Riwayat Transaksi

**Aktor:** Owner, Pegawai. **Sumber:** SRC-03 UC-05, SRC-04 UC-05.

**Tujuan:** melihat daftar dan detail transaksi tersimpan.

**Pre-condition:**

1. Owner/Pegawai sudah login.
2. Sistem dapat diakses.

**Pemicu:** pengguna membuka fitur riwayat transaksi.

**Basic flow:**

1. Pengguna membuka fitur riwayat.
2. Sistem mengambil data transaksi; jika gagal → E1.
3. Jika tidak ada data → A1.
4. Sistem menampilkan daftar riwayat.
5. Pengguna memilih transaksi.
6. Sistem menampilkan detail: daftar menu, jumlah, nomor meja, total, status
   pembayaran.
7. Pengguna memeriksa informasi.
8. Selesai.

**Alternative flow:**

- **A1 — Belum ada transaksi.** Sistem menampilkan informasi bahwa belum ada
  riwayat; pengguna kembali ke halaman sebelumnya.

**Exception flow:**

- **E1 — Data gagal diambil/ditampilkan.** Sistem menampilkan pesan bahwa
  riwayat tidak dapat ditampilkan sementara; pengguna mencoba lagi setelah
  sistem pulih.

**Post-condition:**

1. Riwayat transaksi tersimpan ditampilkan.
2. Pengguna dapat melihat informasi dan status pembayaran.
3. Tidak ada perubahan data selama hanya melihat.

**Constraint:**

1. Harus login.
2. Hanya Owner dan Pegawai yang boleh mengakses.
3. Hanya menampilkan transaksi tersimpan.
4. Informasi harus sesuai data tersimpan.
5. Status pembayaran harus status terbaru.

**Contoh dari skenario:**

- Daftar menampilkan TRX001 Rp40.000 `Lunas` dan TRX002 Rp25.000
  `Belum Lunas`.
- Detail TRX001: 2 Nasi Goreng @Rp15.000, 2 Es Teh @Rp5.000, meja 8,
  total Rp40.000, `Lunas`.
- Tidak ada transaksi hari itu → pesan belum ada riwayat.
- Gangguan pengambilan data → pesan sementara; percobaan ulang berhasil.

**Pengujian minimum:** daftar berisi data, detail, kosong, gagal ambil, akses
tanpa login, akses Owner dan Pegawai, status terbaru setelah UC-04, data tidak
berubah akibat dibuka.

---

### UC-06 — Melihat Rekapitulasi Pendapatan

**Aktor:** Owner. **Sumber:** SRC-03 UC-06, SRC-04 UC-06.

**Tujuan:** menampilkan rekapitulasi transaksi harian.

**Pre-condition:**

1. Owner sudah login.
2. Sistem dapat diakses.

**Pemicu:** Owner membuka menu Rekapitulasi Pendapatan.

**Basic flow:**

1. Owner memilih menu Rekapitulasi Pendapatan.
2. Sistem mengambil transaksi berdasarkan tanggal hari berjalan; jika gagal →
   E1.
3. Sistem memeriksa status setiap transaksi.
4. Sistem menghitung total seluruh transaksi, total `Lunas`, dan total
   `Belum Lunas`; jika gagal → E2.
5. Sistem menampilkan ketiga nilai.
6. Owner melihat rincian.

**Alternative flow:**

- **A1 — Belum ada transaksi hari berjalan.** Sistem menetapkan tiga nilai Rp0
  dan menampilkannya.

**Exception flow:**

- **E1 — Gagal mengambil data transaksi.** Sistem menampilkan pesan bahwa
  rekapitulasi tidak dapat ditampilkan; Owner dapat mencoba lagi.
- **E2 — Gagal menghitung total.** Sistem menampilkan pesan perhitungan gagal;
  Owner dapat mencoba lagi.

**Post-condition:**

1. Total seluruh transaksi hari berjalan ditampilkan.
2. Total `Lunas` ditampilkan.
3. Total `Belum Lunas` ditampilkan.
4. Owner mengetahui nilai transaksi, pembayaran diterima, dan belum diterima.

**Constraint:**

1. Hanya Owner.
2. Dasar perhitungan: tanggal transaksi hari berjalan.
3. Semua transaksi dihitung tanpa membedakan status untuk total nilai.
4. Total nilai = Lunas + Belum Lunas.
5. Total `Lunas` hanya dari status `Lunas`.
6. Total `Belum Lunas` hanya dari status `Belum Lunas`.
7. Tanpa transaksi → tiga nilai Rp0.

**Contoh dari skenario (1 November 2026):**

| Transaksi | Nilai | Status |
|---|---:|---|
| TRX001 | Rp40.000 | Lunas |
| TRX002 | Rp25.000 | Belum Lunas |
| TRX003 | Rp30.000 | Lunas |
| **Total nilai** | **Rp95.000** | semua |
| **Total Lunas** | **Rp70.000** | TRX001 + TRX003 |
| **Total Belum Lunas** | **Rp25.000** | TRX002 |

**Pengujian minimum:** tiga transaksi campuran, hanya Lunas, hanya Belum Lunas,
tanpa transaksi, transaksi tanggal lain tidak ikut, gagal ambil, gagal hitung,
akses Pegawai ditolak, batas pergantian hari WIB.

---

## 10. Aturan perhitungan

### 10.1 Subtotal dan total pesanan

```text
subtotal_item   = harga_satuan × jumlah
total_transaksi = Σ subtotal_item
```

Contoh:

```text
Nasi Goreng: 15.000 × 2 = 30.000
Es Teh:       5.000 × 2 = 10.000
Total:                    40.000
```

Jika jumlah Nasi Goreng berubah menjadi 1:

```text
Nasi Goreng: 15.000 × 1 = 15.000
Es Teh:       5.000 × 2 = 10.000
Total:                    25.000
```

### 10.2 Rekapitulasi

```text
total_nilai        = Σ total_amount semua transaksi hari ini
total_lunas        = Σ total_amount transaksi hari ini dengan status "Lunas"
total_belum_lunas  = Σ total_amount transaksi hari ini dengan status "Belum Lunas"
```

Invarian:

```text
total_nilai = total_lunas + total_belum_lunas
```

Jika tidak ada transaksi:

```text
total_nilai = total_lunas = total_belum_lunas = 0
```

### 10.3 Format tampilan

- Rupiah tanpa desimal: `Rp15.000`.
- Tanggal ditampilkan dalam format Indonesia, misalnya `1 November 2026`.
- Status ditampilkan persis `Lunas` dan `Belum Lunas`.

---

## 11. Kebutuhan non-fungsional

**Fakta sumber:** aplikasi berbasis web, antarmuka sederhana, mudah dioperasikan
pegawai, data transaksi valid, dan hak akses dua peran.

**Turunan yang wajib dipenuhi:**

| Aspek | Target |
|---|---|
| Stack | PHP 8.5.12, Laravel 12, Inertia.js, React, TypeScript, PostgreSQL 17 |
| Keamanan | Password hash, CSRF, XSS protection, SQL injection protection, rate limit login, otorisasi server |
| Integritas | Operasi multi-tabel atomik; tidak ada data parsial |
| Validasi | Validasi server untuk semua input; pesan error bahasa Indonesia |
| Usabilitas | Alur kasir singkat; nomor meja dan total terlihat jelas; konfirmasi hapus |
| Konsistensi | Status, label, format uang, dan kategori seragam |
| Audit dasar | Transaksi mencatat pembuat dan waktu |
| Ketersediaan | Gangguan sementara menampilkan pesan dan memungkinkan coba lagi |
| Zona waktu | Asia/Jakarta untuk tanggal transaksi dan rekap |
| Kompatibilitas | Browser modern (Chrome/Edge/Firefox versi terbaru) |
| Maintainability | Pemisahan controller, validator, service, model; migration; pengujian |
| Deployment | Container di Azure App Service Linux B1; PostgreSQL Flexible Server B1ms; tanpa Redis |

Tidak ada target performa kuantitatif pada dokumen sumber. Untuk MVP, halaman
kasir dan rekap harus tetap responsif pada data harian normal kafe; indeks
basis data pada `transaction_date` dan `payment_status` dianjurkan.

---

## 12. Matriks traceability

| Use case | Spesifikasi | Skenario | Aktor | Data utama |
|---|---|---|---|---|
| UC-01 Login | SRC-03 §1 | SRC-04 §1 (Basic, E1–E3) | Owner, Pegawai | `users` |
| UC-02 Menu | SRC-03 §2 | SRC-04 §2 (Basic 1–3, A1–A2, E1–E2) | Owner | `menus` |
| UC-03 Pesanan | SRC-03 §3 | SRC-04 §3 (Basic, A1–A3, E1–E2) | Pegawai | `transactions`, `transaction_items`, `menus` |
| UC-04 Pembayaran | SRC-03 §4 | SRC-04 §4 (Basic, A1–A2, E1–E2) | Pegawai | `transactions` |
| UC-05 Riwayat | SRC-03 §5 | SRC-04 §5 (Basic, A1, E1) | Owner, Pegawai | `transactions`, `transaction_items` |
| UC-06 Rekap | SRC-03 §6 | SRC-04 §6 (Basic, A1, E1–E2) | Owner | `transactions` |

Jumlah skenario per use case:

| Use case | Basic | Alternative | Exception |
|---|---:|---:|---:|
| UC-01 | 1 | 0 | 3 |
| UC-02 | 3 | 2 | 2 |
| UC-03 | 1 | 3 | 2 |
| UC-04 | 1 | 2 | 2 |
| UC-05 | 1 | 1 | 1 |
| UC-06 | 1 | 1 | 2 |
| **Total** | **8** | **9** | **12** |

---

## 13. Inkonsistensi dan keputusan terbuka

| ID | Temuan | Dampak | Status |
|---|---|---|---|
| OP-01 | Diagram berlabel "VERSI 1" dan arah panah `<<Include>>` tidak konvensional | Pemodelan, bukan perilaku | Gunakan makna fungsional: login wajib; konfirmasi bila diagram final diperlukan |
| OP-02 | Skenario login hanya mencontohkan Owner, spesifikasi mencakup Pegawai | Cakupan pengujian | Uji kedua peran; tidak ada perubahan requirement |
| OP-03 | Password contoh `12345` lemah | Keamanan | Hanya data uji; produksi wajib kata sandi kuat |
| OP-04 | "Rekapitulasi pendapatan" menjumlahkan transaksi `Belum Lunas` | Potensi salah tafsir | Tampilkan tiga nilai terpisah; label "Total Nilai Transaksi" |
| OP-05 | Latar belakang menyebut QR dan tunai, tetapi tidak ada use case metode pembayaran | Ruang lingkup | MVP hanya status pembayaran; integrasi pembayaran di luar lingkup |
| OP-06 | Riwayat disebut "seluruh transaksi", skenario kosong menyebut "hari tersebut" | Filter riwayat | DK-09: tampilkan semua, tanggal terlihat, filter opsional |
| OP-07 | Tidak ada aturan eksplisit pembalikan status `Lunas` → `Belum Lunas` | Perilaku | DK-07: satu arah untuk MVP; konfirmasi bila perlu koreksi |
| OP-08 | Kategori menu tidak didefinisikan sebagai daftar formal | Validasi | DK-02: `Makanan`, `Minuman` |
| OP-09 | Tidak ada format kode transaksi resmi | Desain data | DK-06: `TRX` + nomor urut unik |
| OP-10 | Tidak ada skema basis data pada proposal | Implementasi | Gunakan model §7 sebagai usulan |
| OP-11 | Tidak ada target performa/keamanan kuantitatif | Non-fungsional | Terapkan baseline §11 |
| OP-12 | Tidak ada use case menghapus/mengubah transaksi | Ruang lingkup | DK-13: tidak diimplementasikan |

Keputusan terbuka yang perlu dikonfirmasi ke pemangku kepentingan:

1. Apakah status `Lunas` boleh dikembalikan ke `Belum Lunas` untuk koreksi?
2. Apakah riwayat harus difilter per hari secara default atau menampilkan semua?
3. Apakah kategori menu perlu dapat ditambah Owner, atau tetap dua nilai?
4. Apakah nomor meja perlu master meja dan deteksi bentrok?
5. Apakah diperlukan cetak struk atau ekspor laporan?
6. Apakah pembayaran QR perlu dicatat metode/metadata-nya?

Sampai ada keputusan, implementasi mengikuti DK yang tercantum dan tidak
menambah fitur.

---

## 14. Glosarium

| Istilah | Makna |
|---|---|
| ELDU-SAJI | Nama sistem: EL DU Sistem Aplikasi Kasir dan Jurnal Transaksi |
| Owner | Pemilik kafe; role dengan akses menu dan rekapitulasi |
| Pegawai | Petugas kasir; role dengan akses pesanan dan status pembayaran |
| Menu | Item makanan/minuman dengan nama, harga, dan kategori |
| Transaksi | Catatan pesanan yang tersimpan, memiliki kode, meja, total, dan status |
| Detail transaksi | Item menu beserta harga snapshot, jumlah, dan subtotal |
| Nomor meja | Nomor lokasi pelanggan pada transaksi |
| `Belum Lunas` | Status awal transaksi; pembayaran belum diterima/dikonfirmasi |
| `Lunas` | Status setelah pembayaran diterima dan dikonfirmasi Pegawai |
| Rekapitulasi | Ringkasan total nilai transaksi, total Lunas, dan total Belum Lunas hari ini |
| Basic flow | Alur normal yang berhasil |
| Alternative flow | Variasi sah dari alur normal |
| Exception flow | Penanganan kesalahan atau kegagalan |

---

## 15. Checklist requirement sebelum coding

- [ ] Enam use case dan aktor sudah dipahami.
- [ ] Matriks hak akses disepakati.
- [ ] Model data minimum disepakati.
- [ ] Aturan bisnis BR-01 sampai BR-25 dipetakan ke kode/pengujian.
- [ ] Keputusan DK-01 sampai DK-14 dicatat dan tidak bertentangan dengan sumber.
- [ ] Keputusan terbuka §13 dikonfirmasi bila relevan.
- [ ] Seluruh basic, alternative, dan exception flow memiliki rencana pengujian.
- [ ] Tidak ada fitur di luar §4.2 yang direncanakan.
