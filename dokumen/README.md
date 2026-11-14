# ELDU-SAJI — Instruksi Proyek

Dokumen ini adalah pintu masuk untuk setiap orang (atau agent) yang akan
mengerjakan aplikasi **ELDU-SAJI** pada EL DU Cafe. Baca dokumen ini sampai
selesai sebelum menulis kode.

Ringkasan kebutuhan hasil ekstraksi dari proposal, use case diagram, use case
specification, dan use case scenario ada di [`COMPACTION.md`](./COMPACTION.md).
Dokumen tersebut adalah konteks kerja utama; dokumen ini mengatur cara
mengerjakan, infrastruktur, dan aturan yang wajib dipatuhi.

---

## 0. Ringkasan keputusan

| Pertanyaan | Keputusan |
|---|---|
| Backend | PHP 8.5.12 + Laravel 12 |
| Frontend | React + TypeScript |
| Adapter UI | **Laravel + Inertia.js** (tanpa REST API terpisah) |
| Tampilan | React + Tailwind CSS + Vite |
| Database | **PostgreSQL 17** di Azure Database for PostgreSQL Flexible Server, Burstable **B1ms** |
| Deploy | **Container** (Docker) ke Azure App Service Linux **B1**, bukan `code` |
| Registry | Azure Container Registry **Basic** + managed identity |
| Cache | **Tanpa Redis**; session cookie, rate limit store database |
| Networking | App Service public ingress; PostgreSQL **public access + allowlist IP** |
| CI/CD | GitHub Actions + OIDC + `azure/webapps-deploy` |
| Tags | `project`, `environment`, `owner`, `cost-center`, `managed-by` |
| Monitoring | Application Insights |

Alasan lengkap tiap keputusan ada di §3 sampai §8. Jika Anda ingin mengubah
salah satu keputusan, ubah dulu dokumen ini agar implementasi tidak bercabang.

---

## 1. Konteks singkat

ELDU-SAJI adalah sistem informasi manajemen operasional dan pemesanan berbasis
web untuk EL DU Cafe. Sistem memusatkan pekerjaan kasir: mencatat pesanan,
mengubah nomor meja, mengelola menu, memperbarui status pembayaran, melihat
riwayat transaksi, dan menampilkan rekapitulasi pendapatan harian.

Sistem hanya memiliki **dua peran**:

- **Owner** — mengelola menu, melihat riwayat transaksi, dan melihat
  rekapitulasi pendapatan harian.
- **Pegawai** — memasukkan pesanan, mengubah nomor meja, mengubah status
  pembayaran, dan melihat riwayat transaksi.

Ada enam use case inti: login, mengelola data menu, memasukkan pesanan
pelanggan, mengubah status pembayaran, melihat riwayat transaksi, dan melihat
rekapitulasi pendapatan.

---

## 2. Sumber acuan dan urutan prioritas

| Sumber | Kegunaan |
|---|---|
| `COMPACTION.md` | Ringkasan operasional seluruh requirement, aturan, data, dan skenario uji |
| `TEAM 3 USE CASE SPECIFICATION.pdf` | Acuan formal pre-condition, flow, post-condition, dan constraint setiap use case |
| `TEAM 3 USE CASE SCENARIO REVISI.pdf` | Contoh perilaku normal, alternatif, dan kegagalan yang harus dipenuhi |
| `SISTEM_INFORMASI_MANAJEMEN_OPERASIONAL_DAN_PEMESANAN_PADA_EL_DU (4).pdf` | Latar belakang, tujuan, ruang lingkup, keluaran, personel, dan jadwal proyek |
| `TEAM 3 USE CASE DIAGRAM REVISI.pdf` | Aktor dan hubungan use case (dokumen berlabel "VERSI 1") |

Urutan prioritas saat terjadi perbedaan:

1. Use case specification.
2. Use case scenario.
3. Proposal.
4. Use case diagram.
5. Dokumen ini untuk keputusan teknis.

Jika konflik tidak tercakup oleh keputusan yang sudah dibekukan di dokumen ini,
**jangan menebak diam-diam**. Catat sebagai keputusan terbuka, pilih perilaku
yang paling konservatif, dan minta konfirmasi sebelum dianggap final.

---

## 3. Keputusan teknologi

### 3.1 Ringkasan

| Komponen | Pilihan | Alasan |
|---|---|---|
| Backend | **PHP 8.5.12 / Laravel 12** | Framework MVC matang dan sesuai pengalaman tim |
| Frontend | **React + TypeScript** | UI interaktif dan komponen terstruktur |
| Adapter UI | **Inertia.js** | Menghubungkan Laravel dan React tanpa REST API terpisah |
| Styling | **Tailwind CSS** | Utility CSS untuk dashboard kasir responsif |
| ORM | **Eloquent** | Relasi, migration, transaksi, dan soft delete |
| Validasi | **Form Request Laravel** | Validasi server-side terstruktur |
| Testing | **Pest/PHPUnit + Laravel Dusk opsional** | Feature, unit, dan browser test |
| Runtime frontend | **Node.js 26 LTS** | Build Vite/React; bukan backend utama |
| Basis data | **PostgreSQL 17** (Azure Database for PostgreSQL Flexible Server) | Sesuai permintaan, andal untuk data transaksi |
| Session | **Cookie driver** | Tanpa Redis; data sesi kecil dan terenkripsi |
| Rate limit | **Database store** | Tanpa Redis; cukup untuk satu instance |
| Container | **Docker multi-stage** | PHP runtime + build asset React |
| Registry | **Azure Container Registry Basic** | Pull image oleh App Service via managed identity |
| Hosting | **Azure App Service Linux, plan B1** | Sesuai permintaan; biaya rendah |
| CI/CD | **GitHub Actions + OIDC** | Tanpa secret jangka panjang |
| Monitoring | **Application Insights** | Log dan error terpusat |

### 3.2 Mengapa Laravel + Inertia + React

Kebutuhan aplikasi didominasi CRUD dengan autentikasi dua peran, validasi
server, transaksi basis data, dan halaman dashboard. Laravel menyediakan
komponen matang untuk kebutuhan tersebut, sedangkan Inertia dan React
memberikan tampilan interaktif tanpa REST API terpisah:

- Laravel Breeze/Fortify untuk autentikasi session dan middleware role.
- Session Laravel berbasis cookie/database; tidak memerlukan Redis.
- CSRF Laravel, escaping Blade/Inertia, dan security headers.
- Rate limiting Laravel dengan cache/database store.
- Eloquent untuk migration, relasi, transaksi, dan soft delete.
- Form Request Laravel untuk validasi dan pesan error.
- Inertia + React + Vite untuk halaman interaktif dalam satu aplikasi.

Alternatif yang dipertimbangkan:

| Alternatif | Kapan cocok | Kenapa tidak dipilih |
|---|---|---|
| **NestJS + Prisma** | Tim besar, API-first, butuh DI ketat | Terlalu banyak lapisan untuk 6 use case; frontend dan auth masih harus dirakit |
| **Next.js (App Router)** | Butuh SEO, halaman publik, atau SPA | Form kasir dan session-based auth lebih rumit; migration/ORM tetap dipilih terpisah |
| **Express/Fastify + Drizzle** | Butuh kontrol penuh dan ukuran minimal | Auth, CSRF, session, rate limit, validasi, dan struktur proyek harus dirakit sendiri |
| **Remix/React Router** | Tim nyaman dengan React | Menambah kompleksitas hidrasi untuk aplikasi internal yang form-heavy |

Laravel dipilih karena sudah pernah digunakan, ekosistemnya besar, dokumentasi
dan bantuan AI melimpah, serta cocok untuk aplikasi CRUD internal.

### 3.3 Batasan versi

- PHP dikunci pada versi yang kompatibel dengan Laravel 12; Node 26 dipakai untuk
  build asset Vite/React dan dikunci di `.nvmrc`.
- Jangan menambahkan package Laravel/Node tanpa memeriksa kompatibilitas versinya.
- Jalankan `composer install --no-dev --optimize-autoloader` di production dan
  `npm ci` saat build asset.
- Commit `package-lock.json`.
- Perbarui dependensi hanya lewat PR yang menjalankan seluruh pengujian.

---

## 4. Infrastruktur Azure

### 4.1 Topologi produksi

```text
Pengguna (Owner/Pegawai)
        |
        | HTTPS
        v
Azure App Service (Linux, B1, container)
  - PHP 8.5.12 + Laravel 12 + Node.js 26 untuk asset
  - Public ingress: aktif
  - Managed identity -> ACR (AcrPull)
        |
        | PostgreSQL 5432, SSL wajib
        v
Azure Database for PostgreSQL Flexible Server
  - Burstable B1ms, PostgreSQL 17
  - Public access + firewall allowlist
  - Tanpa Redis
```

Komponen pendukung:

```text
GitHub (repo + Actions)
        |
        | OIDC (tanpa secret)
        v
Azure Container Registry (Basic) --image--> App Service
        |
        +--> Application Insights (log/error)
```

### 4.2 Wilayah dan penamaan

Gunakan satu wilayah untuk App Service dan PostgreSQL, disarankan
**`southeastasia`** (Singapura) atau **`indonesiacentral`** bila tersedia dan
SKU-nya mendukung. Keduanya lebih dekat ke Pekanbaru daripada Eropa/Amerika.

Contoh penamaan:

| Resource | Nama contoh |
|---|---|
| Resource group | `rg-eldu-saji` |
| Container registry | `acreldusaji` (huruf kecil, unik global) |
| App Service plan | `asp-eldu-saji` |
| Web app | `eldu-saji` |
| PostgreSQL | `pg-eldu-saji` |
| Database | `eldu_saji` |
| Application Insights | `appi-eldu-saji` |

Ganti nama yang mengandung `<...>` sebelum menjalankan perintah.

### 4.3 Tags

Tags adalah metadata key-value pada resource Azure. Tags **tidak mengubah
perilaku aplikasi**; kegunaannya untuk:

- Mengetahui siapa pemilik resource.
- Memisahkan biaya per proyek atau lingkungan di Cost Management.
- Menandai lingkungan (`production`, `staging`, `dev`).
- Memudahkan pencarian dan otomasi kebijakan.

Tag yang wajib dipakai:

| Key | Nilai contoh | Fungsi |
|---|---|---|
| `project` | `eldu-saji` | Identitas proyek |
| `environment` | `production` | Pemisahan biaya dan akses |
| `owner` | `team-3-rplbo` | Penanggung jawab |
| `cost-center` | `rplbo-2026` | Atribusi biaya kampus |
| `managed-by` | `github-actions` | Menandai resource yang dikelola otomasi |

Terapkan saat membuat resource:

```bash
TAGS="project=eldu-saji environment=production owner=team-3-rplbo cost-center=rplbo-2026"
az group create -n rg-eldu-saji -l southeastasia --tags $TAGS
az acr create -g rg-eldu-saji -n acreldusaji --sku Basic --tags $TAGS
az appservice plan create -g rg-eldu-saji -n asp-eldu-saji --is-linux --sku B1 --tags $TAGS
```

Jangan memakai tag untuk menyimpan rahasia.

---

## 5. Pilihan deploy: container, bukan code

### 5.1 Rekomendasi

Gunakan **custom container** pada App Service Linux.

Alasan:

1. **Laravel membutuhkan PHP, sedangkan Node 26 hanya diperlukan saat build asset.**
   Container memberi PHP/FrankenPHP yang konsisten dan Node 26 yang terkontrol
   tanpa bergantung pada runtime bawaan App Service.
2. **Build reprodusibel.** Dependency Laravel/PHP, build asset React, dan runtime diuji di
   image yang sama dengan yang dijalankan di Azure.
3. **Tidak bergantung pada Oryx.** Perilaku build App Service dapat berubah;
   Dockerfile menghilangkan variabel itu.
4. **Konsisten dengan lokal.** Tim menjalankan container yang sama di laptop
   dan di Azure.
5. **Mudah rollback.** Rollback cukup menunjuk ke tag image sebelumnya.

Kapan `code` lebih baik:

- Jika tim ingin menghindari Docker dan ACR.
- Jika bersedia memakai runtime PHP bawaan App Service dan mengatur build asset secara terpisah.
- Jika aplikasi tidak memerlukan dependensi sistem tambahan.

Untuk proyek ini, keuntungan container lebih besar daripada biaya tambahannya
(ACR Basic dan build image di CI).

### 5.2 Konsekuensi

- Diperlukan Azure Container Registry (Basic).
- Cold start sedikit lebih lama karena pull image.
- Setiap perubahan harus melalui build image, bukan sekadar push kode.
- `WEBSITES_PORT=8080` wajib diatur untuk FrankenPHP.

### 5.3 Build-time vs runtime

React bukan server. Pada `npm run build`, Vite mengompilasi komponen React
menjadi file JavaScript dan CSS statis di `public/build`. Laravel menyajikan
HTML awal, lalu browser mengunduh asset tersebut dan menjalankan React.
Inertia mengirim data halaman sebagai page props, bukan response REST API.

Konsekuensinya:

- **Node 26 hanya dipakai saat build**, bukan saat aplikasi melayani pengguna.
- Runtime produksi hanya membutuhkan **PHP + FrankenPHP**.
- Tidak ada proses Node, Next.js, atau Vite dev server di produksi.
- Tidak ada deployment frontend terpisah dan tidak ada CORS.
- Jika memilih App Service **Code + runtime PHP**, asset harus dibangun di CI
  dan folder `public/build` ikut dideploy.
- Jika memilih **container**, runtime PHP berada di dalam image; App Service
  tidak perlu memilih stack PHP.
- Jangan mengaktifkan Inertia SSR pada MVP. Inertia SSR membutuhkan proses Node
  tambahan di runtime dan membuat deployment B1 lebih kompleks.

Alur produksi:

```text
GitHub Actions
  ├── Node 26: npm ci && npm run build -> public/build
  ├── PHP: composer install --no-dev
  └── Docker build -> image berisi PHP + public/build
                         |
                         v
Azure App Service (container)
  └── FrankenPHP + Laravel
        ├── route/controller
        ├── session/auth
        ├── PostgreSQL
        └── menyajikan public/build
                         |
                         v
Browser
  └── HTML + JS/CSS -> React berjalan di browser
```

### 5.4 Dockerfile acuan

Gunakan FrankenPHP agar Laravel berjalan sebagai satu web process yang mudah
dijalankan pada App Service. Node 26 hanya ada di stage build asset.

```dockerfile
# syntax=docker/dockerfile:1

FROM node:26-bookworm-slim AS assets
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM dunglas/frankenphp:php8.5-bookworm AS runtime
WORKDIR /app
ENV APP_ENV=production \
    APP_DEBUG=false \
    SERVER_NAME=:8080 \
    TZ=Asia/Jakarta

RUN install-php-extensions \
    pdo_pgsql intl opcache mbstring xml ctype fileinfo tokenizer

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev --no-interaction --prefer-dist \
    --optimize-autoloader --no-scripts

COPY . .
COPY --from=assets /app/public/build ./public/build
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN php artisan package:discover --ansi \
 && chmod +x /usr/local/bin/entrypoint.sh \
 && chown -R www-data:www-data storage bootstrap/cache

USER www-data
EXPOSE 8080
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
```

`docker/Caddyfile`:

```text
:8080 {
    root * /app/public
    encode gzip
    php_server
}
```

`docker/entrypoint.sh`:

```sh
#!/bin/sh
set -eu

# Migration dijalankan sebelum trafik diterima.
php artisan migrate --force

# Cache dibangun saat runtime agar memakai environment App Service.
php artisan config:cache
php artisan view:cache

exec frankenphp run --config /etc/caddy/Caddyfile
```

Aturan container:

- Jangan menyalin `.env` ke image.
- Jangan menjalankan aplikasi sebagai root.
- Gunakan `.dockerignore` untuk `node_modules`, `vendor`, `.git`, `tests`, dan
  `dokumen`.
- Jangan menjalankan `php artisan optimize` saat build karena cache config akan
  membekukan environment build, bukan environment App Service.
- Jangan mengaktifkan `route:cache` selama route health masih berupa closure;
  gunakan controller bila ingin route cache.
- Node 26 hanya dipakai pada tahap build asset.
- Laravel menyimpan cache aplikasi di `bootstrap/cache`; storage persisten hanya
  untuk kebutuhan upload, bukan data transaksi.

### 5.5 Port dan health check

FrankenPHP menerima port melalui `SERVER_NAME=:8080` dan App Service memakai
`WEBSITES_PORT=8080`.

Sediakan route health Laravel:

```php
// routes/web.php
use Illuminate\Support\Facades\DB;

Route::get('/health', function () {
    DB::connection()->getPdo();
    return response()->json(['status' => 'ok']);
});
```

Aktifkan health check App Service ke `/health` agar instance yang gagal
koneksi basis data tidak dianggap sehat.

---

---

## 6. PostgreSQL Flexible Server

### 6.1 Spesifikasi

| Parameter | Nilai | Alasan |
|---|---|---|
| Tier | Burstable | Beban kafe rendah dan tidak kontinu |
| SKU | `Standard_B1ms` | 1 vCore, 2 GiB RAM, biaya paling rendah |
| Versi | 17 | Stabil dan didukung Azure |
| Storage | 32 GiB | Minimum; cukup untuk transaksi kafe |
| Storage autogrow | Enabled | Mencegah basis data masuk mode read-only |
| Backup retention | 14 hari | Di atas minimum 7 hari |
| High availability | Nonaktif | B1ms + biaya; aktifkan hanya bila diperlukan |
| Networking | Public access + firewall allowlist | Sederhana untuk MVP dan tim |

### 6.2 Batas koneksi

B1ms memiliki **50 koneksi maksimum, 35 koneksi pengguna**. Karena itu:

- Batasi pool aplikasi ke **maksimal 10 koneksi**.
- Jangan membuka koneksi baru per request.
- Jangan menjalankan migration dan aplikasi dengan pool terpisah yang besar.
- PgBouncer **tidak tersedia** pada tier Burstable. Jika koneksi menjadi
  masalah, naikkan tier atau kurangi jumlah instance.

Contoh konfigurasi pool di `config/database.php`:

```php
'pgsql' => [
    'driver' => 'pgsql',
    'host' => env('DB_HOST'),
    'port' => env('DB_PORT', 5432),
    'database' => env('DB_DATABASE'),
    'username' => env('DB_USERNAME'),
    'password' => env('DB_PASSWORD'),
    'sslmode' => env('DB_SSLMODE', 'require'),
    'pool' => [
        'min' => 0,
        'max' => 10,
    ],
],
```

Catatan SSL: Azure mewajibkan SSL. Jika PHP/PDO gagal memverifikasi sertifikat,
gunakan CA bundle resmi Azure dan set `ssl.ca`; jangan menonaktifkan verifikasi
di produksi.

### 6.3 Public access dan allowlist

Rekomendasi:

- **Jangan** memilih “Allow public access from any Azure service within Azure”.
  Opsi itu membuka firewall untuk semua pelanggan Azure, bukan hanya langganan
  Anda.
- Gunakan **explicit IP allowlist**:
  1. Outbound IP App Service.
  2. IP publik pengembang yang sedang bekerja.
- Untuk pengembangan lokal, lebih baik memakai PostgreSQL di Docker daripada
  membuka IP rumah ke database produksi.

Outbound IP App Service dapat berubah saat scaling atau pemeliharaan platform.
Periksa ulang setelah perubahan dan dokumentasikan sebagai prosedur operasi.

### 6.4 Kapan pindah ke private access

Pindah ke **private access (VNet integration)** jika:

- Database tidak boleh memiliki endpoint publik sama sekali.
- Ada kebutuhan kepatuhan atau audit jaringan.
- Tim sudah siap mengelola VNet, subnet delegated, private DNS zone, dan akses
  pengembangan melalui VPN/Bastion.

App Service B1 **mendukung VNet integration outbound**, tetapi kompleksitas
operasionalnya lebih tinggi. Untuk MVP kafe dengan satu instance, public access
dengan allowlist sudah memadai. Jika pindah:

1. Buat VNet dan subnet untuk App Service integration.
2. Buat subnet delegated `Microsoft.DBforPostgreSQL/flexibleServers`.
3. Buat Private DNS zone `*.postgres.database.azure.com`.
4. Buat ulang PostgreSQL dengan private access (tidak bisa migrasi in-place
   dari public ke private).
5. Integrasikan App Service ke subnet.
6. Nonaktifkan public access.
7. Sediakan jalur akses pengembangan (VPN atau jump host).

---

## 7. Tanpa Redis

Redis tidak dipakai. Penggantinya:

| Kebutuhan | Tanpa Redis |
|---|---|
| Session | Laravel session driver `cookie` atau `database` |
| Rate limit login | Laravel rate limiter dengan store database |
| Cache data | Tidak ada cache; query langsung ke PostgreSQL |
| Queue/background job | Tidak diperlukan pada ruang lingkup ini |
| Lock | Transaksi PostgreSQL dan unique constraint |

Konsekuensi:

- Session cookie harus kecil; simpan hanya ID pengguna dan flash message.
- Rate limit menambah satu tabel; jalankan migration-nya.
- Jika kelak butuh cache atau session lintas region, baru pertimbangkan Redis.

Konfigurasi session:

```ts
// config/session.ts
driver: 'cookie',
cookieName: 'eldu_session',
age: '8h',
httpOnly: true,
secure: true,      // produksi; false hanya untuk lokal HTTP
sameSite: 'lax',
```

---

## 8. Continuous deployment

### 8.1 Alur

```text
push ke main
   |
   v
GitHub Actions
   1. install + lint + typecheck
   2. test (PostgreSQL service container)
   3. docker build
   4. push ke ACR (tag = commit SHA)
   5. webapps-deploy -> App Service pull image
   |
   v
App Service (B1)
   - container restart
   - entrypoint menjalankan migration
   - aplikasi menerima trafik
```

### 8.2 Autentikasi GitHub ke Azure

Gunakan **OIDC federated credential**, bukan publish profile atau client secret
jangka panjang.

```bash
# 1. App registration + service principal
az ad app create --display-name gh-eldu-saji
APP_ID=$(az ad app list --display-name gh-eldu-saji --query "[0].appId" -o tsv)
SP_ID=$(az ad sp create --id "$APP_ID" --query id -o tsv)

# 2. Federated credential untuk branch main
az ad app federated-credential create --id "$APP_ID" --parameters '{
  "name": "github-main",
  "issuer": "https://token.actions.githubusercontent.com",
  "subject": "repo:<ORG>/<REPO>:ref:refs/heads/main",
  "audiences": ["api://AzureADTokenExchange"]
}'

# 3. Izin minimum: push image ke ACR dan deploy web app saja
ACR_ID=$(az acr show -g rg-eldu-saji -n acreldusaji --query id -o tsv)
APP_ID_RESOURCE=$(az webapp show -g rg-eldu-saji -n eldu-saji --query id -o tsv)
az role assignment create --assignee "$SP_ID" --role AcrPush --scope "$ACR_ID"
az role assignment create --assignee "$SP_ID" --role "Website Contributor" --scope "$APP_ID_RESOURCE"
```

Jangan memberikan `Contributor` pada seluruh resource group jika tidak perlu.
`AcrPush` hanya untuk registry, `Website Contributor` hanya untuk web app.

Simpan sebagai repository variables/secrets:

| Nama | Jenis | Isi |
|---|---|---|
| `AZURE_CLIENT_ID` | variable | `$APP_ID` |
| `AZURE_TENANT_ID` | variable | tenant ID |
| `AZURE_SUBSCRIPTION_ID` | variable | subscription ID |
| `ACR_NAME` | variable | `acreldusaji` |
| `ACR_LOGIN_SERVER` | variable | `acreldusaji.azurecr.io` |
| `AZURE_WEBAPP_NAME` | variable | `eldu-saji` |
| `AZURE_RESOURCE_GROUP` | variable | `rg-eldu-saji` |

Tidak ada secret berupa password di GitHub.

### 8.3 Workflow acuan

`.github/workflows/deploy.yml`:

```yaml
name: test-and-deploy

on:
  push:
    branches: [main]
  workflow_dispatch:

permissions:
  id-token: write
  contents: read

concurrency:
  group: production
  cancel-in-progress: false

jobs:
  test:
    runs-on: ubuntu-latest
    services:
      postgres:
        image: postgres:17
        env:
          POSTGRES_USER: eldu
          POSTGRES_PASSWORD: eldu
          POSTGRES_DB: eldu_test
        ports: ['5432:5432']
        options: >-
          --health-cmd "pg_isready -U eldu -d eldu_test"
          --health-interval 5s
          --health-timeout 5s
          --health-retries 10
    env:
      APP_ENV: testing
      APP_KEY: base64:test-key-for-ci-only
      DB_CONNECTION: pgsql
      DB_HOST: 127.0.0.1
      DB_PORT: 5432
      DB_DATABASE: eldu_test
      DB_USERNAME: eldu
      DB_PASSWORD: eldu
      DB_SSLMODE: disable
      SESSION_DRIVER: array
      CACHE_STORE: array
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.5'
          extensions: mbstring, pdo_pgsql
          coverage: none
      - uses: actions/setup-node@v4
        with:
          node-version: 26
          cache: npm
      - run: composer install --no-interaction --prefer-dist
      - run: npm ci
      - run: npm run lint
      - run: npm run typecheck
      - run: npm run build
      - run: php artisan migrate --force
      - run: php artisan test


  deploy:
    needs: test
    runs-on: ubuntu-latest
    if: github.ref == 'refs/heads/main'
    steps:
      - uses: actions/checkout@v4

      - uses: azure/login@v2
        with:
          client-id: ${{ vars.AZURE_CLIENT_ID }}
          tenant-id: ${{ vars.AZURE_TENANT_ID }}
          subscription-id: ${{ vars.AZURE_SUBSCRIPTION_ID }}

      - name: Build and push image
        run: |
          az acr login --name "${{ vars.ACR_NAME }}"
          IMAGE="${{ vars.ACR_LOGIN_SERVER }}/eldu-saji:${{ github.sha }}"
          docker build -t "$IMAGE" .
          docker push "$IMAGE"

      - uses: azure/webapps-deploy@v3
        with:
          app-name: ${{ vars.AZURE_WEBAPP_NAME }}
          images: ${{ vars.ACR_LOGIN_SERVER }}/eldu-saji:${{ github.sha }}
```

Catatan:

- Tag image memakai commit SHA agar rollback jelas.
- Jangan memakai tag `latest` sebagai satu-satunya referensi.
- `concurrency` mencegah dua deploy produksi berjalan bersamaan.

### 8.4 Keterbatasan plan B1

| Fitur | B1 |
|---|---|
| Deployment slot | **Tidak tersedia** |
| Autoscale | **Tidak tersedia** |
| Backup App Service | Hanya production slot |
| Swap staging/production | Tidak bisa |
| Zero-downtime deploy | Tidak dijamin |

Konsekuensi: setiap deploy menyebabkan restart container dan downtime singkat.
Untuk kafe, lakukan deploy di luar jam sibuk. Jika nanti butuh staging slot dan
swap tanpa downtime, naikkan ke **S1**.

---

## 9. Langkah provisioning Azure

Jalankan berurutan. Ganti nilai placeholder.

### 9.1 Variabel

```bash
RG=rg-eldu-saji
LOC=southeastasia
ACR=acreldusaji
PLAN=asp-eldu-saji
APP=eldu-saji
DB=pg-eldu-saji
DBADMIN=elduadmin
DBPASS='<kata-sandi-kuat>'
TAGS="project=eldu-saji environment=production owner=team-3-rplbo cost-center=rplbo-2026"
```

### 9.2 Resource group dan registry

```bash
az group create -n "$RG" -l "$LOC" --tags $TAGS

az acr create -g "$RG" -n "$ACR" --sku Basic --tags $TAGS
az acr config authentication-as-arm update -r "$ACR" --status enabled
```

### 9.3 App Service

```bash
az appservice plan create -g "$RG" -n "$PLAN" \
  --is-linux --sku B1 --location "$LOC" --tags $TAGS

az webapp create -g "$RG" -p "$PLAN" -n "$APP" \
  --deployment-container-image-name "nginx:latest" \
  --tags $TAGS
```

Image `nginx:latest` hanya placeholder agar web app dibuat sebagai container
Linux. Image aplikasi dipasang pada §9.9.

### 9.4 Managed identity untuk ACR

```bash
PRINCIPAL_ID=$(az webapp identity assign -g "$RG" -n "$APP" --query principalId -o tsv)
ACR_ID=$(az acr show -g "$RG" -n "$ACR" --query id -o tsv)
az role assignment create --assignee "$PRINCIPAL_ID" --scope "$ACR_ID" --role AcrPull

az webapp config set -g "$RG" -n "$APP" \
  --generic-configurations '{"acrUseManagedIdentityCreds": true}'
```

### 9.5 PostgreSQL

```bash
az postgres flexible-server create -g "$RG" -n "$DB" -l "$LOC" \
  --tier Burstable --sku-name Standard_B1ms --version 17 \
  --storage-size 32 --storage-auto-grow Enabled \
  --backup-retention 14 \
  --admin-user "$DBADMIN" --admin-password "$DBPASS" \
  --public-access None --tags $TAGS

az postgres flexible-server db create -g "$RG" -s "$DB" -d eldu_saji
```

### 9.6 Firewall allowlist

```bash
# Outbound IP App Service
OUTBOUND=$(az webapp show -g "$RG" -n "$APP" --query outboundIpAddresses -o tsv)
i=0
for ip in ${OUTBOUND//,/ }; do
  i=$((i+1))
  az postgres flexible-server firewall-rule create \
    -g "$RG" -n "$DB" --rule-name "app-$i" \
    --start-ip-address "$ip" --end-ip-address "$ip"
done

# IP pengembang (ganti dengan IP publik Anda)
az postgres flexible-server firewall-rule create \
  -g "$RG" -n "$DB" --rule-name "dev-laptop" \
  --start-ip-address "<IP_ANDA>" --end-ip-address "<IP_ANDA>"
```

### 9.7 App settings

```bash
az webapp config appsettings set -g "$RG" -n "$APP" --settings \
  WEBSITES_PORT=8080 \
  HOST=0.0.0.0 \
  APP_ENV=production \
  APP_KEY="<hasil-php-artisan-key-generate-show>" \
  APP_URL="https://$APP.azurewebsites.net" \
  TZ=Asia/Jakarta \
  LOG_LEVEL=info \
  DB_HOST="$DB.postgres.database.azure.com" \
  DB_PORT=5432 \
  DB_USERNAME="$DBADMIN" \
  DB_PASSWORD="$DBPASS" \
  DB_DATABASE=eldu_saji \
  DB_SSLMODE=require \
  SESSION_DRIVER=cookie \
  CACHE_STORE=database
```

Catatan keamanan: untuk produksi yang lebih ketat, simpan `APP_KEY` dan
`DB_PASSWORD` di Azure Key Vault dan gunakan Key Vault reference pada app
settings. Minimal, app settings App Service sudah terenkripsi saat disimpan dan
tidak ditampilkan kembali di portal.

### 9.8 HTTPS dan health check

```bash
az webapp update -g "$RG" -n "$APP" --https-only true
az webapp config set -g "$RG" -n "$APP" \
  --generic-configurations '{"healthCheckPath": "/health"}'
```

### 9.9 Deploy pertama

```bash
az acr login -n "$ACR"
docker build -t "$ACR.azurecr.io/eldu-saji:initial" .
docker push "$ACR.azurecr.io/eldu-saji:initial"

az webapp config container set -g "$RG" -n "$APP" \
  --container-image-name "$ACR.azurecr.io/eldu-saji:initial"
```

Buka `https://<app>.azurewebsites.net/health`, lalu halaman login.

---

## 10. Lingkungan pengembangan lokal

### 10.1 PostgreSQL lokal

`compose.yaml`:

```yaml
services:
  db:
    image: postgres:17
    environment:
      POSTGRES_USER: eldu
      POSTGRES_PASSWORD: eldu
      POSTGRES_DB: eldu_saji
    ports:
      - "5432:5432"
    volumes:
      - pgdata:/var/lib/postgresql/data
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U eldu -d eldu_saji"]
      interval: 5s
      timeout: 5s
      retries: 10

volumes:
  pgdata:
```

Jalankan `docker compose up -d db`.

### 10.2 Environment lokal

`.env` (jangan di-commit):

```dotenv
APP_ENV=local
TZ=Asia/Jakarta
PORT=3333
HOST=127.0.0.1
APP_KEY=<hasil php artisan key:generate --show>
APP_URL=http://localhost:3333
DB_HOST=127.0.0.1
DB_PORT=5432
DB_USERNAME=eldu
DB_PASSWORD=eldu
DB_DATABASE=eldu_saji
DB_SSLMODE=disable
SESSION_DRIVER=cookie
CACHE_STORE=database
LOG_LEVEL=debug
```

`.env.example` wajib memuat semua key tanpa nilai rahasia.

### 10.3 Perintah harian

| Perintah | Fungsi |
|---|---|
| `npm ci` | Install dependency sesuai lockfile |
| `php artisan serve` | Jalankan server pengembangan |
| `php artisan migrate` | Jalankan migration |
| `php artisan migrate:rollback` | Rollback satu batch |
| `php artisan db:seed` | Isi data awal |
| `php artisan test` | Jalankan pengujian |
| `npm run lint` | ESLint pada React/TypeScript |
| `npm run typecheck` | `tsc --noEmit`/TypeScript |
| `composer test` | Pest/PHPUnit |
| `php artisan key:generate` | Buat `APP_KEY` |
| `docker compose up -d db` | PostgreSQL lokal |

---

## 11. Struktur proyek

```text
.
├── app/
│   ├── controllers/
│   │   ├── auth_controller.ts
│   │   ├── menus_controller.ts
│   │   ├── orders_controller.ts
│   │   ├── payments_controller.ts
│   │   ├── transactions_controller.ts
│   │   └── reports_controller.ts
│   ├── middleware/
│   │   ├── auth_middleware.ts
│   │   ├── role_middleware.ts
│   │   └── silent_auth_middleware.ts
│   ├── models/
│   │   ├── user.ts
│   │   ├── menu.ts
│   │   ├── transaction.ts
│   │   └── transaction_item.ts
│   ├── services/
│   │   ├── order_service.ts
│   │   ├── payment_service.ts
│   │   └── report_service.ts
│   ├── validators/
│   │   ├── menu_validator.ts
│   │   ├── order_validator.ts
│   │   └── payment_validator.ts
│   └── policies/
│       └── transaction_policy.ts
├── config/
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
├── resources/views/
│   ├── layouts/
│   ├── auth/
│   ├── menus/
│   ├── orders/
│   ├── payments/
│   ├── transactions/
│   └── reports/
├── routes/web.ts
├── start/
│   ├── env.ts
│   ├── kernel.ts
│   └── routes.ts
├── tests/
│   ├── functional/
│   └── unit/
├── docker/entrypoint.sh
├── Dockerfile
├── compose.yaml
├── .dockerignore
├── .github/workflows/deploy.yml
├── dokumen/
└── README.md
```

Aturan lapisan:

- Controller hanya menangani request/response dan memanggil service.
- Validator memeriksa bentuk input.
- Service memegang aturan bisnis dan transaksi basis data.
- Model memegang relasi dan query.
- Policy memegang keputusan otorisasi.
- View hanya menampilkan data; tidak menghitung total.

---

## 12. Modul, route, dan hak akses

| Modul | Aktor | Route acuan | Use case |
|---|---|---|---|
| Autentikasi | Owner, Pegawai | `GET/POST /login`, `POST /logout` | UC-01 |
| Pengelolaan menu | Owner | `GET /menus`, `POST /menus`, `GET /menus/:id/edit`, `PUT /menus/:id`, `DELETE /menus/:id` | UC-02 |
| Pemesanan | Pegawai | `GET /orders`, `POST /orders`, `PATCH /transactions/:id/table` | UC-03 |
| Status pembayaran | Pegawai | `GET /payments`, `PATCH /transactions/:id/payment` | UC-04 |
| Riwayat transaksi | Owner, Pegawai | `GET /transactions`, `GET /transactions/:id` | UC-05 |
| Rekapitulasi harian | Owner | `GET /reports/daily` | UC-06 |
| Health check | Publik | `GET /health` | Operasional |

Matriks akses:

| Use case | Owner | Pegawai |
|---|---:|---:|
| UC-01 Melakukan Login | Ya | Ya |
| UC-02 Mengelola Data Menu | Ya | Tidak |
| UC-03 Memasukkan Pesanan Pelanggan | Tidak | Ya |
| UC-04 Mengubah Status Pembayaran | Tidak | Ya |
| UC-05 Melihat Riwayat Transaksi | Ya | Ya |
| UC-06 Melihat Rekapitulasi Pendapatan | Ya | Tidak |

Aturan akses:

- Semua route selain `/login` dan `/health` memerlukan sesi.
- Otorisasi diperiksa di server pada setiap request.
- Route milik role lain ditolak (`403`), bukan hanya disembunyikan.
- Setelah login, Owner diarahkan ke `/menus` atau `/reports/daily`; Pegawai ke
  `/orders`.
- Logout menghapus sesi dan tidak dapat diulang dengan tombol back.

---

## 13. Model data minimum

Detail lengkap ada di `COMPACTION.md`. Ringkasnya:

| Entitas | Data utama | Catatan |
|---|---|---|
| `users` | nama, username unik, password hash, role | Role `owner` atau `pegawai` |
| `menus` | nama, harga, kategori, `deleted_at` | Harga integer rupiah; soft delete |
| `transactions` | kode, nomor meja, tanggal, total, status, pembuat | Status awal `Belum Lunas` |
| `transaction_items` | transaksi, menu, nama menu, harga satuan, jumlah, subtotal | Snapshot nama dan harga |

Aturan data:

- Harga, subtotal, dan total disimpan sebagai **integer rupiah**, bukan float.
- Gunakan `bigint` untuk ID dan agregat bila diperlukan; `SUM(integer)` di
  PostgreSQL menghasilkan `bigint`.
- Kode transaksi dibuat server dari **sequence PostgreSQL**, bukan menghitung
  `max(id) + 1`.
- `transactions.total_amount` harus sama dengan jumlah seluruh
  `transaction_items.subtotal`.
- `transaction_items.subtotal` harus sama dengan `unit_price × quantity`.
- Menu yang sudah dipakai transaksi tidak boleh dihapus permanen.
- Tidak ada tabel metode pembayaran, stok, pelanggan, atau meja pada MVP.

Contoh pembuatan kode transaksi:

```sql
CREATE SEQUENCE transaction_code_seq START 1;

-- dalam transaksi:
SELECT 'TRX' || LPAD(nextval('transaction_code_seq')::text, 3, '0');
```

---

## 14. Aturan bisnis wajib

| ID | Aturan |
|---|---|
| BR-01 | Login wajib sebelum mengakses fitur apa pun. |
| BR-02 | Sistem hanya memiliki dua role: Owner dan Pegawai. |
| BR-03 | Owner hanya boleh mengakses menu dan rekapitulasi; Pegawai hanya boleh mengakses pemesanan dan status pembayaran; keduanya boleh melihat riwayat. |
| BR-04 | Data menu wajib memiliki nama, harga, dan kategori. |
| BR-05 | Harga menu harus lebih besar dari nol dan berupa bilangan bulat rupiah. |
| BR-06 | Kategori menu hanya `Makanan` atau `Minuman`. |
| BR-07 | Penghapusan menu wajib melalui konfirmasi. |
| BR-08 | Pesanan baru selalu memiliki status pembayaran `Belum Lunas`. |
| BR-09 | Jumlah setiap item pesanan harus bilangan bulat lebih besar dari nol. |
| BR-10 | Setiap pesanan wajib memiliki nomor meja. |
| BR-11 | Subtotal dan total dihitung server dari harga menu yang tersimpan, bukan dari input klien. |
| BR-12 | Nomor meja hanya dapat diubah pada transaksi yang sudah tersimpan; perubahan meja tidak boleh mengubah item, harga, atau total. |
| BR-13 | Status pembayaran hanya dapat diubah pada transaksi yang tersimpan. |
| BR-14 | Status boleh menjadi `Lunas` hanya setelah pembayaran diterima dan dikonfirmasi Pegawai. |
| BR-15 | Pada MVP, transisi status bersifat satu arah: `Belum Lunas` → `Lunas`. Pembalikan status belum menjadi bagian ruang lingkup dan memerlukan keputusan baru. |
| BR-16 | Riwayat transaksi bersifat baca-saja; membuka riwayat tidak boleh mengubah data. |
| BR-17 | Riwayat dan rekapitulasi selalu memakai status pembayaran terbaru yang tersimpan. |
| BR-18 | Rekapitulasi hanya untuk Owner dan hanya menghitung transaksi pada hari berjalan menurut WIB. |
| BR-19 | Total nilai transaksi = total Lunas + total Belum Lunas; seluruh status ikut dihitung. |
| BR-20 | Jika belum ada transaksi pada hari berjalan, ketiga nilai rekapitulasi ditampilkan sebagai `Rp0`. |
| BR-21 | Operasi simpan, ubah, dan hapus harus atomik. Kegagalan tidak boleh meninggalkan data setengah jadi. |
| BR-22 | Kode transaksi dibuat server, unik, dan tidak dipakai ulang. |
| BR-23 | Perhitungan uang tidak boleh memakai floating point. |
| BR-24 | Tanggal dan waktu transaksi menggunakan zona waktu Asia/Jakarta. |

Catatan UI: angka "total nilai seluruh transaksi" **bukan** pendapatan bersih,
karena mencakup transaksi yang belum lunas. Gunakan label **Total Nilai
Transaksi**, **Total Lunas**, dan **Total Belum Lunas**.

---

## 15. Aturan validasi dan penanganan error

### 15.1 Validasi umum

- Validasi wajib dilakukan di server dengan Form Request Laravel; validasi browser hanya
  untuk kenyamanan.
- Input teks di-`trim` sebelum diperiksa.
- Field wajib yang kosong ditolak dengan pesan yang menyebut field tersebut.
- Harga dan jumlah harus bilangan bulat; tidak boleh negatif atau nol.
- Nomor meja harus bilangan bulat positif.
- Kategori harus salah satu dari nilai yang diizinkan.
- Menu yang dipilih harus ada, belum dihapus, dan tersedia saat transaksi dibuat.

### 15.2 Pesan error

- Gunakan bahasa Indonesia yang jelas dan tidak menyalahkan pengguna.
- Login gagal memakai pesan umum, misalnya "Username atau password salah",
  tanpa mengungkap field mana yang keliru.
- Gangguan sistem memakai pesan sementara, misalnya "Proses login tidak dapat
  dilakukan untuk sementara waktu. Silakan coba lagi."
- Jangan tampilkan stack trace, query SQL, atau detail internal kepada pengguna.
- Setiap kegagalan harus memiliki jalur coba lagi yang jelas.

### 15.3 Konsistensi data

- Gunakan `db.transaction` untuk operasi yang menulis lebih dari satu tabel.
- Jangan menyimpan transaksi baru jika penyimpanan detail item gagal.
- Jangan memperbarui status jika penyimpanan gagal.
- Cegah double submit dengan menonaktifkan tombol saat proses berjalan dan
  unique constraint/idempotency pada operasi simpan.
- Setelah kegagalan, data sebelumnya harus tetap utuh.
- Gunakan constraint basis data sebagai pertahanan terakhir:

```sql
ALTER TABLE menus ADD CONSTRAINT menus_price_positive CHECK (price > 0);
ALTER TABLE transaction_items ADD CONSTRAINT items_qty_positive CHECK (quantity > 0);
ALTER TABLE transaction_items ADD CONSTRAINT items_subtotal_match
  CHECK (subtotal = unit_price * quantity);
```

---

## 16. Aturan keamanan

- Kata sandi disimpan memakai hashing Laravel (bcrypt/Argon2id);
  tidak pernah plaintext.
- Kata sandi contoh `12345` pada dokumen skenario hanya untuk pengujian, bukan
  kredensial produksi.
- Aktifkan CSRF Laravel dan security headers; escape output React/Inertia.
- Gunakan Eloquent/query builder; jangan menyusun SQL dari input pengguna.
- Terapkan rate limit login berbasis database, misalnya 5 percobaan per menit
  per IP + username.
- Regenerasi session setelah login dan hapus sesi saat logout.
- Periksa otorisasi role pada setiap route, bukan hanya di navigasi.
- Jangan menaruh kredensial, token, atau `.env` di repositori.
- Jangan mencatat kata sandi atau data sensitif di log.
- Wajib HTTPS (`--https-only true`); cookie `Secure` di produksi.
- Batasi akses database dengan allowlist IP; jangan membuka ke semua Azure.
- Perbarui dependensi yang memiliki kerentanan kritis sebelum serah terima.
- Gunakan managed identity untuk ACR; hindari registry password.
- Gunakan OIDC untuk GitHub Actions; hindari client secret jangka panjang.

---

## 17. Aturan antarmuka

- Seluruh teks antarmuka menggunakan bahasa Indonesia.
- Antarmuka harus sederhana dan mudah dipakai pegawai saat kasir sibuk.
- Prioritaskan tampilan desktop untuk kasir, tetapi tetap dapat digunakan pada
  layar yang lebih kecil.
- Format uang menggunakan `Rp15.000` tanpa desimal.
- Gunakan label status yang konsisten: `Lunas` dan `Belum Lunas`.
- Tampilkan konfirmasi sebelum menghapus menu.
- Tampilkan empty state yang jelas, misalnya "Belum terdapat riwayat transaksi".
- Tampilkan umpan balik sukses atau gagal setelah setiap aksi.
- Nomor meja harus terlihat jelas pada formulir dan detail transaksi.
- Jangan mengandalkan warna saja untuk membedakan status pembayaran.

---

## 18. Aturan pengujian

Setiap use case wajib memiliki pengujian otomatis untuk:

1. Basic flow.
2. Seluruh alternative flow.
3. Seluruh exception flow.
4. Pemeriksaan hak akses untuk role yang tidak berwenang.
5. Perhitungan total dan rekapitulasi.

Pengujian minimum yang wajib ada:

- Login berhasil untuk Owner dan Pegawai.
- Login gagal karena field kosong, kredensial salah, dan gangguan sistem.
- Tambah, ubah, hapus, dan batal pada data menu.
- Validasi field menu tidak lengkap dan kegagalan penyimpanan.
- Pesanan dengan total Rp40.000 dan perubahan jumlah menjadi Rp25.000.
- Pembatalan pesanan sebelum disimpan.
- Perubahan nomor meja dari 5 menjadi 8 tanpa mengubah total.
- Jumlah pesanan nol ditolak.
- Perubahan status pembayaran menjadi Lunas dan kegagalan penyimpanannya.
- Riwayat kosong, daftar, dan detail transaksi.
- Rekapitulasi dengan nilai 95.000 / 70.000 / 25.000.
- Rekapitulasi kosong dengan tiga nilai Rp0.
- Kegagalan mengambil data dan kegagalan menghitung rekapitulasi.
- Percobaan akses lintas role.
- Kode transaksi unik saat dua permintaan bersamaan.
- Pool koneksi tidak melebihi batas saat pengujian beban ringan.

Pengujian memakai PostgreSQL, bukan SQLite, agar perilaku constraint, `CHECK`,
dan tipe data sama dengan produksi. Gunakan database uji terpisah dan reset
dengan migration + seeder.

---

## 19. Aturan dokumentasi dan perubahan

- Setiap perubahan perilaku harus merujuk ke ID use case (`UC-01` sampai
  `UC-06`).
- Jika perilaku berubah, perbarui `COMPACTION.md` dan dokumen terkait.
- Jangan mengubah contoh, status, atau aturan bisnis hanya agar kode lulus;
  perbaiki kode atau ajukan perubahan requirement.
- Setiap keputusan baru dicatat di bagian "Keputusan terbuka" pada
  `COMPACTION.md`.
- Jangan menambahkan fitur di luar ruang lingkup tanpa persetujuan.
- Dokumentasi tidak boleh memuat kredensial nyata.
- Catat perubahan konfigurasi Azure (app settings, firewall, versi image) di
  changelog operasional.

---

## 20. Aturan Git dan kolaborasi

- Repositori Git berada di akar proyek, bukan hanya di folder `dokumen/`.
- Branch utama `main` harus selalu berada dalam kondisi dapat dijalankan.
- Gunakan branch fitur: `feat/uc-03-pemesanan`, `fix/uc-04-status-pembayaran`,
  atau `docs/instruksi-proyek`.
- Gunakan commit yang kecil dan fokus. Format yang dianjurkan:

  ```text
  feat(uc-03): simpan pesanan dan detail item
  fix(uc-04): pertahankan status saat penyimpanan gagal
  test(uc-06): tambah kasus rekapitulasi kosong
  docs: perbarui aturan validasi menu
  chore(ci): pin node 26 dan perbaiki workflow deploy
  ```

- Jangan commit `node_modules/`, `build/`, `.env`, atau berkas sementara.
- Commit `package-lock.json` agar dependensi konsisten.
- Setiap pull request harus memuat: use case terkait, ringkasan perubahan, cara
  menguji, dan bukti pengujian.
- Perubahan skema basis data harus melalui migration, bukan edit manual.
- Perubahan workflow deploy harus diuji di branch sebelum digabung.

---

## 21. Alur implementasi

Kerjakan secara berurutan:

1. **Fondasi proyek** — inisialisasi repo, Laravel 12, Inertia, React, TypeScript
   strict, Tailwind, ESLint, Prettier, `.env.example`, Dockerfile, dan
   `compose.yaml`.
2. **Skema data** — migration PostgreSQL, model Eloquent, relasi, sequence kode
   transaksi, seeder akun Owner/Pegawai dan menu contoh.
3. **Autentikasi dan otorisasi** — UC-01, session cookie, middleware role,
   redirect per role, rate limit login.
4. **Pengelolaan menu** — UC-02, Form Request Laravel, konfirmasi hapus, soft delete.
5. **Pemesanan** — UC-03, kalkulasi server, status awal, perubahan nomor meja.
6. **Status pembayaran** — UC-04, transisi satu arah, penanganan kegagalan.
7. **Riwayat transaksi** — UC-05, daftar, detail, empty state.
8. **Rekapitulasi** — UC-06, agregasi tanggal WIB, tiga nilai, zero state.
9. **Pengerasan** — constraint, atomicity, error handling, pengujian seluruh
   flow.
10. **Infrastruktur Azure** — ACR, App Service, PostgreSQL, allowlist, app
    settings, health check.
11. **CI/CD** — GitHub Actions OIDC, build image, deploy, rollback.
12. **Serah terima** — panduan penggunaan, data uji, dokumentasi, demo.

Setiap langkah selesai beserta pengujiannya sebelum lanjut.

---

## 22. Operasi dan pemeliharaan

### 22.1 Deploy

- Push ke `main` memicu test dan deploy.
- Deploy hanya berjalan jika seluruh test lulus.
- Deploy dilakukan di luar jam sibuk karena B1 tidak memiliki slot.

### 22.2 Rollback

Rollback aplikasi:

```bash
# Tunjuk kembali ke image commit sebelumnya
az webapp config container set -g rg-eldu-saji -n eldu-saji \
  --container-image-name acreldusaji.azurecr.io/eldu-saji:<commit-lama>
```

Rollback migration:

```bash
php artisan migrate:rollback
```

Rollback migration hanya aman jika perubahan skema kompatibel dengan data lama.
Untuk perubahan yang merusak, gunakan backup/restore.

### 22.3 Backup

- PostgreSQL: backup otomatis 14 hari; restore lewat portal atau
  `az postgres flexible-server restore`.
- Sebelum perubahan besar, buat dump manual:

```bash
pg_dump "host=<host> port=5432 dbname=eldu_saji user=<user> sslmode=require" \
  -Fc -f backup-eldu-saji-$(date +%F).dump
```

- Uji restore secara berkala; backup yang belum diuji belum bisa diandalkan.

### 22.4 Monitoring

- Aktifkan Application Insights pada App Service.
- Pantau: error rate, response time, container restart, koneksi PostgreSQL,
  storage, dan CPU.
- Buat alert untuk storage > 80% dan error rate > 5%.
- Periksa log container dengan `az webapp log tail`.

### 22.5 Runbook singkat

| Gejala | Tindakan |
|---|---|
| Container tidak start | Periksa `az webapp log tail`, `WEBSITES_PORT`, `APP_KEY`, dan koneksi DB |
| 500 saat query | Periksa SSL, allowlist IP, kredensial, dan batas koneksi |
| Login selalu gagal | Periksa hash password, session driver, dan `APP_KEY` |
| Rekapitulasi salah | Periksa zona waktu dan `transaction_date` |
| Deploy sukses tetapi UI lama | Periksa tag image dan pull ACR |
| DB read-only | Periksa storage; aktifkan autogrow dan naikkan ukuran |

---

## 23. Perkiraan biaya

Perkiraan kasar, harga aktual bergantung wilayah dan kurs:

| Komponen | Perkiraan per bulan |
|---|---:|
| App Service B1 Linux | ~USD 13 |
| Azure Container Registry Basic | ~USD 5 |
| PostgreSQL B1ms + 32 GiB | ~USD 15–20 |
| Application Insights | ~USD 0–5 |
| **Total** | **~USD 35–45** |

Penghematan:

- Hentikan PostgreSQL saat tidak dipakai (otomatis start setelah 7 hari).
- Gunakan satu resource group dan satu wilayah.
- Hapus resource setelah demo jika tidak diperlukan.
- Manfaatkan kredit Azure for Students bila tersedia.

---

## 24. Definition of Done

Sebuah fitur dianggap selesai jika:

- [ ] Perilaku sesuai use case specification dan scenario terkait.
- [ ] Hak akses role diperiksa di server.
- [ ] Validasi Form Request dan pesan error sudah lengkap.
- [ ] Basic, alternative, dan exception flow memiliki pengujian.
- [ ] Perhitungan uang dan total diuji.
- [ ] Tidak ada data parsial saat terjadi kegagalan.
- [ ] Tidak ada kredensial atau data sensitif di repositori.
- [ ] Tampilan menggunakan bahasa Indonesia dan format rupiah yang konsisten.
- [ ] Migration dan seeder berjalan dari database kosong.
- [ ] `composer test`, `npm run lint`, dan `npm run typecheck` lulus.
- [ ] Image Docker berhasil dibangun dan dijalankan lokal.
- [ ] `/health` mengembalikan status sehat.
- [ ] Deploy ke App Service berhasil dan dapat diakses via HTTPS.
- [ ] Dokumentasi diperbarui bila ada perubahan perilaku.
- [ ] Kode ditinjau sebelum digabung ke `main`.

---

## 25. Yang tidak boleh dilakukan

- Menambah fitur di luar enam use case tanpa persetujuan.
- Menghitung total harga di browser lalu mempercayainya di server.
- Menyimpan harga atau total sebagai floating point.
- Menghapus permanen menu yang sudah dipakai transaksi.
- Mengubah status pembayaran tanpa transaksi tersimpan.
- Mengizinkan pembalikan status `Lunas` ke `Belum Lunas` tanpa keputusan baru.
- Menyembunyikan tombol sebagai satu-satunya kontrol akses.
- Menampilkan stack trace atau query kepada pengguna.
- Meng-commit `.env`, kata sandi, atau token.
- Memakai `latest` sebagai satu-satunya tag produksi.
- Mengaktifkan “Allow public access from any Azure service” pada PostgreSQL.
- Menonaktifkan verifikasi SSL database di produksi.
- Menjalankan container sebagai root.
- Mengubah dokumen requirement agar cocok dengan bug implementasi.

---

## 26. Checklist awal

- [ ] Baca `COMPACTION.md` dan enam use case terkait.
- [ ] Pastikan repositori Git berada di akar proyek.
- [ ] Install Node 26 dan Docker.
- [ ] Jalankan `npm ci` dan `docker compose up -d db`.
- [ ] Salin `.env.example` menjadi `.env` dan isi `APP_KEY`.
- [ ] Jalankan migration dan seeder.
- [ ] Buat akun Owner dan Pegawai untuk pengembangan dengan kata sandi kuat.
- [ ] Pastikan zona waktu aplikasi `Asia/Jakarta`.
- [ ] Jalankan `composer test`, `npm run lint`, `npm run typecheck`, dan `php artisan test`.
- [ ] Build image dan jalankan container lokal.
- [ ] Siapkan resource Azure sesuai §9.
- [ ] Konfigurasi OIDC dan workflow deploy.
- [ ] Catat keputusan terbuka yang belum disepakati.
