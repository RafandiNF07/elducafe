# ELDU-SAJI — Aturan Proyek (WAJIB)

Sumber kebenaran: `dokumen/README.md`, `dokumen/COMPACTION.md`, dan `PLAN.md`.
Jika panduan generik Boost bertentangan dengan dokumen proyek, **dokumen proyek menang**.

- Ruang lingkup hanya UC-01 sampai UC-06. Jangan menambah fitur di luar itu.
- Stack: PHP 8.5.12, Laravel 12, Inertia v3, React 19 + TypeScript strict,
  Tailwind CSS 4, PostgreSQL 17.
- Arsitektur: MVC + Service Layer + Form Request + Policy. Controller tipis;
  perhitungan bisnis di Service.
- Halaman React berada di `resources/js/pages` (huruf kecil), sesuai `PLAN.md`.
- Uang selalu integer rupiah; tidak boleh floating point. Total dihitung server.
- Zona waktu `Asia/Jakarta`. Tanggal transaksi dari
  `now() AT TIME ZONE 'Asia/Jakarta'`.
- Pengujian memakai PostgreSQL, bukan SQLite.
- Deploy ke **Azure App Service (container) + ACR**, bukan Laravel Cloud.
- Bahasa antarmuka Indonesia; status pembayaran `Lunas` / `Belum Lunas`.
- Jangan mengubah dokumen requirement agar cocok dengan bug implementasi.
