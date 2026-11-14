# ELDU-SAJI

Sistem informasi manajemen operasional dan pemesanan untuk EL DU Cafe.

## Dokumen acuan

- Instruksi proyek dan keputusan teknis: [`dokumen/README.md`](dokumen/README.md)
- Ringkasan requirement, aturan bisnis, dan model data:
  [`dokumen/COMPACTION.md`](dokumen/COMPACTION.md)
- Rencana implementasi per fase: [`PLAN.md`](PLAN.md)

## Stack

PHP 8.5.12, Laravel 12, Inertia v3, React 19 + TypeScript strict, Tailwind CSS 4,
Vite 7, PostgreSQL 17, Pest 4.

## Menjalankan lokal

Prasyarat: PHP 8.5 dengan ekstensi `pdo_pgsql`, Composer, Node 26, dan Docker.

```sh
cp .env.example .env
php artisan key:generate
docker compose up -d db
php artisan migrate
npm ci
npm run dev
php artisan serve --port=3333
```

Buka `http://localhost:3333`. Health check: `http://localhost:3333/health`.

Database pengembangan: `eldu_saji` (user `eldu`, password `eldu`). Database uji:
`eldu_saji_test`. Keduanya dibuat oleh `docker/postgres/init.sql` saat volume
PostgreSQL pertama kali diinisialisasi.

## Perintah penting

| Perintah | Fungsi |
|---|---|
| `composer test` | Pengujian Pest/PHPUnit dengan PostgreSQL |
| `npm run lint` | ESLint |
| `npm run typecheck` | `tsc --noEmit` |
| `npm run build` | Build asset produksi |
| `docker build -t eldu-saji:local .` | Build image aplikasi |

## Struktur

- `app/Http/Controllers` — controller tipis per use case
- `app/Http/Requests` — Form Request (validasi)
- `app/Services` — aturan bisnis dan transaksi basis data
- `app/Models` — model Eloquent
- `app/Policies` — otorisasi per peran
- `resources/js/pages` — halaman React (dikerjakan Desainer)
- `routes/web.php` — route Inertia
- `docker/` — Caddyfile, entrypoint, init database
