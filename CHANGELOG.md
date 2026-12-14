# Catatan Perubahan

## 2026-11-18 — Integrasi desain FE ke halaman Inertia

**Jenis:** `feat(ui)`

**Ringkasan:** Tampilan frontend dari tim FE (`ELDUSAJIPOS`) diterapkan ke
halaman React/Inertia di proyek Laravel. Logic, route, props, validasi, dan
pengujian backend tetap dipertahankan.

### Perubahan

- Menambahkan `resources/css/eldu.css` berisi design system FE (warna biru,
  card, badge, sidebar, navbar, modal, tabel, form, toast) dan aturan responsif.
- Menambahkan logo `public/assets/logo-horizontal.png` dan
  `public/assets/logo-vertical.png`.
- Menambahkan `resources/js/components/AppShell.tsx` untuk navbar Pegawai dan
  sidebar Owner, dengan menu aktif, nama pengguna, dan logout.
- Menambahkan `resources/js/components/FlashToast.tsx` untuk pesan
  `flash.success` dan `flash.error`.
- Menulis ulang halaman berikut agar memakai desain FE:
  - `Login.tsx` — logo, tab role, show/hide password, remember, error per field.
  - `Orders.tsx` — grid menu + keranjang, stepper qty, Simpan & Lunas, ubah meja,
    dan daftar transaksi hari ini.
  - `Payments.tsx` — daftar transaksi + panel detail, alasan perubahan status,
    konfirmasi, dan riwayat audit.
  - `Transactions.tsx` — kartu untuk Pegawai, tabel untuk Owner, filter tanggal,
    pagination, dan panel detail.
  - `ReportsDaily.tsx` — tiga kartu rekapitulasi.
  - `Menus.tsx` — tabel menu, filter, modal tambah/ubah, upload foto, dan
    konfirmasi hapus.
- Mengimpor `eldu.css` melalui `resources/js/app.tsx`.
- Menambahkan favicon dan Google Fonts (DM Mono/Space Mono) di
  `resources/views/app.blade.php`.
- Menambahkan dependency `lucide-react` untuk ikon desain FE.

### Yang tidak berubah

- Route dan nama komponen Inertia.
- Nama props dan bentuk payload sesuai `dokumen lama/06-kontrak-dan-rencana/KONTRAK_DATA.md`.
- Validasi server, `errors`, `flash`, dan `useForm`.
- Fitur kontrak: `pay_now`, ubah nomor meja, alasan + audit status pembayaran,
  pagination, filter tanggal, dan soft delete menu.
- Tidak menambahkan data palsu seperti grafik historis atau tanggal hardcoded.

### Verifikasi

- `npm run typecheck` — lulus.
- `npm run lint` — lulus.
- `npm run build` — lulus.
- `php artisan test --compact` — **164 passed (811 assertions)**.
