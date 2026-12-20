<?php

namespace App\Services;

use App\Exceptions\LoginGangguanException;
use App\Exceptions\LoginRateLimitException;
use App\Exceptions\RekapDataException;
use App\Exceptions\RekapPerhitunganException;
use App\Exceptions\TransaksiTidakDitemukanException;
use App\Models\Akun;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Support\Money;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;
use UnexpectedValueException;

/**
 * Kelas control Sistem pada class diagram dan sequence diagram ELDU-SAJI.
 *
 * Mengorkestrasi langsung seluruh operasi antarmuka (boundary) terhadap entity
 * Akun, Menu, Transaksi, dan DetailTransaksi sesuai SD-01 sampai SD-30.
 */
class Sistem
{
    /**
     * @var array<string, string>
     */
    private array $loginValidationErrors = [];

    /**
     * @var array<string, array<int, string>>
     */
    private array $menuValidationErrors = [];

    /**
     * @var array<string, array<int, string>>
     */
    private array $orderValidationErrors = [];

    /**
     * login(username, password)
     */
    public function login(string $username, string $password, ?string $rateLimitKey = null): ?Akun
    {
        if (! $this->periksaKelengkapanData($username, $password)) {
            return null;
        }

        try {
            if ($rateLimitKey !== null && RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
                throw new LoginRateLimitException(
                    'Terlalu banyak percobaan. Coba lagi dalam 1 menit.',
                    RateLimiter::availableIn($rateLimitKey),
                );
            }

            $akun = Akun::periksaKecocokanAkun($username, $password);

            if ($akun === null) {
                if ($rateLimitKey !== null) {
                    RateLimiter::hit($rateLimitKey, 60);
                }

                return null;
            }

            $this->identifikasiPeran($akun);

            Auth::login($akun);
            session()->regenerate();

            if ($rateLimitKey !== null) {
                RateLimiter::clear($rateLimitKey);
            }

            return $akun;
        } catch (LoginRateLimitException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new LoginGangguanException(
                'Proses login tidak dapat dilakukan untuk sementara waktu…',
                previous: $exception,
            );
        }
    }

    /**
     * logout(idAkun)
     */
    public function logout(int $idAkun): bool
    {
        return Akun::akhiriSesi($idAkun);
    }

    /**
     * periksaKelengkapanData(username, password)
     */
    public function periksaKelengkapanData(string $username, string $password): bool
    {
        $this->loginValidationErrors = [];

        if (trim($username) === '') {
            $this->loginValidationErrors['username'] = 'Username wajib diisi.';
        }

        if ($password === '') {
            $this->loginValidationErrors['password'] = 'Password wajib diisi.';
        }

        return $this->loginValidationErrors === [];
    }

    /**
     * Pesan validasi kelengkapan login terakhir dari periksaKelengkapanData().
     *
     * @return array<string, string>
     */
    public function loginValidationErrors(): array
    {
        return $this->loginValidationErrors;
    }

    /**
     * identifikasiPeran(akun)
     */
    public function identifikasiPeran(Akun $akun): string
    {
        return $akun->peran;
    }

    /**
     * mintaFormulirMenu()
     *
     * Mengembalikan struktur formulir menu kosong untuk boundary kelola menu.
     *
     * @return array{nama: string, harga: string, kategori: string}
     */
    public function mintaFormulirMenu(): array
    {
        return [
            'nama' => '',
            'harga' => '0.00',
            'kategori' => Menu::KATEGORI_MAKANAN,
        ];
    }

    /**
     * ambilDaftarMenu(): List<Menu>
     *
     * @return Collection<int, Menu>
     */
    public function ambilDaftarMenu(): Collection
    {
        return Menu::ambilSemuaMenu();
    }

    /**
     * tambahMenu(nama, harga, kategori)
     */
    public function tambahMenu(string $nama, string $harga, string $kategori): bool
    {
        if (! $this->validasiDataMenu($nama, $harga, $kategori)) {
            throw ValidationException::withMessages($this->menuValidationErrors);
        }

        return Menu::simpanMenu($nama, $harga, $kategori);
    }

    /**
     * ubahMenu(idMenu, nama, harga, kategori)
     */
    public function ubahMenu(int $idMenu, string $nama, string $harga, string $kategori): bool
    {
        if (! $this->validasiDataMenu($nama, $harga, $kategori, $idMenu)) {
            throw ValidationException::withMessages($this->menuValidationErrors);
        }

        return Menu::perbaruiMenu($idMenu, $nama, $harga, $kategori);
    }

    /**
     * hapusMenu(idMenu)
     */
    public function hapusMenu(int $idMenu): bool
    {
        return Menu::hapusMenu($idMenu);
    }

    /**
     * validasiDataMenu(nama, harga, kategori)
     */
    public function validasiDataMenu(
        string $nama,
        string $harga,
        string $kategori,
        ?int $ignoreIdMenu = null,
    ): bool {
        $uniqueNama = Rule::unique('menu', 'nama')->withoutTrashed('deletedAt');

        if ($ignoreIdMenu !== null) {
            $uniqueNama->ignore($ignoreIdMenu, 'idMenu');
        }

        $validator = Validator::make(
            [
                'nama' => trim($nama),
                'harga' => trim($harga),
                'kategori' => trim($kategori),
            ],
            [
                'nama' => ['required', 'string', 'max:100', $uniqueNama],
                'harga' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
                'kategori' => ['required', Rule::in([Menu::KATEGORI_MAKANAN, Menu::KATEGORI_MINUMAN])],
            ],
            [
                'nama.required' => 'Nama menu wajib diisi.',
                'nama.max' => 'Nama menu maksimal 100 karakter.',
                'nama.unique' => 'Menu dengan nama tersebut sudah ada.',
                'harga.required' => 'Harga menu wajib diisi.',
                'harga.numeric' => 'Harga harus berupa angka.',
                'harga.gt' => 'Harga menu harus lebih dari nol.',
                'harga.max' => 'Harga menu melebihi batas maksimum.',
                'kategori.required' => 'Kategori wajib dipilih.',
                'kategori.in' => "Kategori hanya boleh 'Makanan' atau 'Minuman'.",
            ],
        );

        if ($validator->fails()) {
            $this->menuValidationErrors = $validator->errors()->toArray();

            return false;
        }

        $this->menuValidationErrors = [];

        return true;
    }

    /**
     * kirimPesanan(itemPesanan, noMeja)
     *
     * @param  array<int, mixed>  $itemPesanan
     * @return array{items: array<int, array{menu_id: int, quantity: int}>, rincian: array<int, array<string, mixed>>, totalHarga: string}
     */
    public function kirimPesanan(array $itemPesanan, int $noMeja): array
    {
        if (! $this->validasiPesanan($itemPesanan)) {
            throw ValidationException::withMessages($this->orderValidationErrors);
        }

        $items = collect($this->normalizeOrderItems($itemPesanan))
            ->map(fn (array $item): array => [
                'menu_id' => (int) $item['idMenu'],
                'quantity' => (int) $item['jumlah'],
            ])
            ->all();

        $menuIds = collect($items)->pluck('menu_id')->unique()->values()->all();
        $menus = Menu::query()->whereIn('idMenu', $menuIds)->get()->keyBy('idMenu');

        $rincian = [];

        foreach ($items as $item) {
            $menu = $menus->get($item['menu_id']);

            if ($menu === null) {
                throw ValidationException::withMessages([
                    'items' => 'Menu tidak ditemukan.',
                ]);
            }

            $hargaSatuan = (string) $menu->harga;
            $jumlah = (int) $item['quantity'];
            $subtotal = Money::mul($hargaSatuan, $jumlah);

            $rincian[] = [
                'idMenu' => $menu->idMenu,
                'menu_id' => $menu->idMenu,
                'nama' => $menu->nama,
                'hargaSatuan' => $hargaSatuan,
                'jumlah' => $jumlah,
                'quantity' => $jumlah,
                'subtotal' => $subtotal,
            ];
        }

        $totalHarga = $this->hitungTotalHarga($rincian);

        return [
            'items' => $items,
            'rincian' => $rincian,
            'totalHarga' => $totalHarga,
        ];
    }

    /**
     * validasiPesanan(itemPesanan): bool
     *
     * @param  array<int, mixed>  $itemPesanan
     */
    public function validasiPesanan(array $itemPesanan): bool
    {
        $normalized = $this->normalizeOrderItems($itemPesanan);

        $validator = Validator::make(
            ['items' => $normalized],
            [
                'items' => ['required', 'array', 'min:1'],
                'items.*' => ['array'],
                'items.*.idMenu' => ['required', 'integer', Rule::exists('menu', 'idMenu')->withoutTrashed('deletedAt')],
                'items.*.jumlah' => ['required', 'integer', 'min:1'],
            ],
            [
                'items.required' => 'Pesanan harus memiliki minimal satu item.',
                'items.array' => 'Format pesanan tidak valid.',
                'items.min' => 'Pesanan harus memiliki minimal satu item.',
                'items.*.array' => 'Format item pesanan tidak valid.',
                'items.*.idMenu.required' => 'Menu wajib dipilih.',
                'items.*.idMenu.integer' => 'Menu tidak valid.',
                'items.*.idMenu.exists' => 'Menu tidak ditemukan.',
                'items.*.jumlah.required' => 'Jumlah wajib diisi.',
                'items.*.jumlah.integer' => 'Jumlah harus berupa bilangan bulat.',
                'items.*.jumlah.min' => 'Jumlah harus lebih dari nol.',
            ],
        );

        if ($validator->fails()) {
            $this->orderValidationErrors = $validator->errors()->toArray();

            return false;
        }

        $this->orderValidationErrors = [];

        return true;
    }

    /**
     * hitungTotalHarga(itemPesanan): decimal sebagai string dua digit.
     *
     * @param  array<int, array{idMenu?: int, menu_id?: int, jumlah?: int, quantity?: int, hargaSatuan?: string}>  $itemPesanan
     */
    public function hitungTotalHarga(array $itemPesanan): string
    {
        $missingPriceIds = collect($itemPesanan)
            ->filter(fn (array $item): bool => ! isset($item['hargaSatuan']))
            ->map(fn (array $item): int => (int) ($item['idMenu'] ?? $item['menu_id'] ?? 0))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $menus = $missingPriceIds === []
            ? new Collection
            : Menu::query()->whereIn('idMenu', $missingPriceIds)->get()->keyBy('idMenu');

        $totalCents = 0;

        foreach ($itemPesanan as $item) {
            $hargaSatuan = $item['hargaSatuan'] ?? null;

            if ($hargaSatuan === null) {
                $idMenu = (int) ($item['idMenu'] ?? $item['menu_id'] ?? 0);
                $menu = $menus->get($idMenu);

                if ($menu === null) {
                    continue;
                }

                $hargaSatuan = (string) $menu->harga;
            }

            $jumlah = (int) ($item['jumlah'] ?? $item['quantity'] ?? 0);
            $totalCents += Money::toCents(Money::mul((string) $hargaSatuan, $jumlah));
        }

        return Money::fromCents($totalCents);
    }

    /**
     * simpanPesanan(itemPesanan, noMeja)
     *
     * @param  array<int, mixed>  $itemPesanan
     */
    public function simpanPesanan(array $itemPesanan, int $noMeja): Transaksi
    {
        $pesanan = $this->kirimPesanan($itemPesanan, $noMeja);

        $details = collect($pesanan['rincian'])
            ->map(fn (array $item): array => [
                'idMenu' => (int) $item['idMenu'],
                'hargaSatuan' => (string) $item['hargaSatuan'],
                'jumlah' => (int) $item['jumlah'],
                'subtotal' => (string) $item['subtotal'],
            ])
            ->all();

        $transaksi = null;
        $tersimpan = Transaksi::simpanTransaksi(
            (int) Auth::id(),
            $details,
            $noMeja,
            $pesanan['totalHarga'],
            $transaksi,
        );

        if (! $tersimpan || $transaksi === null) {
            throw new RuntimeException('Transaksi gagal disimpan.');
        }

        return $transaksi->load('detailTransaksi');
    }

    /**
     * ubahNomorMeja(idTransaksi, noMejaBaru)
     */
    public function ubahNomorMeja(string $idTransaksi, int $noMejaBaru): bool
    {
        $transaksi = $this->cariTransaksi($idTransaksi);

        return Transaksi::perbaruiNomorMeja($transaksi->idTransaksi, $noMejaBaru);
    }

    /**
     * ambilDaftarTransaksi(): List<Transaksi>
     *
     * @return Collection<int, Transaksi>
     */
    public function ambilDaftarTransaksi(): Collection
    {
        return Transaksi::ambilSemuaTransaksi();
    }

    /**
     * ambilDetailTransaksi(idTransaksi): Transaksi
     */
    public function ambilDetailTransaksi(string $idTransaksi): Transaksi
    {
        return Transaksi::ambilDetailTransaksi($idTransaksi);
    }

    /**
     * cariTransaksi(idTransaksi): Transaksi
     */
    public function cariTransaksi(string $idTransaksi): Transaksi
    {
        $transaksi = Transaksi::cariTransaksi($idTransaksi);

        if ($transaksi === null) {
            throw new TransaksiTidakDitemukanException('Transaksi tidak ditemukan.');
        }

        return $transaksi;
    }

    /**
     * ubahStatusPembayaran(idTransaksi, statusBaru)
     */
    public function ubahStatusPembayaran(string $idTransaksi, string $statusBaru): bool
    {
        if ($statusBaru !== Transaksi::STATUS_LUNAS) {
            throw ValidationException::withMessages([
                'statusPembayaran' => 'Status pembayaran hanya dapat diubah menjadi Lunas.',
            ]);
        }

        return DB::transaction(function () use ($idTransaksi, $statusBaru): bool {
            $transaksi = Transaksi::query()
                ->lockForUpdate()
                ->find($idTransaksi);

            if ($transaksi === null) {
                throw new ModelNotFoundException('Transaksi tidak ditemukan.');
            }

            if ($transaksi->statusPembayaran === $statusBaru) {
                throw ValidationException::withMessages([
                    'statusPembayaran' => "Status pembayaran sudah {$statusBaru}.",
                ]);
            }

            if ($transaksi->statusPembayaran !== Transaksi::STATUS_BELUM_LUNAS) {
                throw ValidationException::withMessages([
                    'statusPembayaran' => 'Status pembayaran hanya dapat diubah dari Belum Lunas menjadi Lunas.',
                ]);
            }

            return Transaksi::perbaruiStatusPembayaran($transaksi->idTransaksi, $statusBaru);
        });
    }

    /**
     * ambilRekapPendapatan(tanggal)
     *
     * @return array{date: string, total_amount: string, paid_amount: string, unpaid_amount: string, transaction_count: int, transactions: Collection<int, Transaksi>}
     */
    public function ambilRekapPendapatan(DateTimeInterface|string $tanggal): array
    {
        $date = $tanggal instanceof DateTimeInterface
            ? $tanggal->format('Y-m-d')
            : $tanggal;

        try {
            $daftarTransaksi = Transaksi::ambilTransaksiByTanggal($date);
        } catch (Throwable $exception) {
            throw new RekapDataException(
                'Rekapitulasi pendapatan gagal diambil. Silakan coba lagi.',
                previous: $exception,
            );
        }

        try {
            if ($daftarTransaksi->isEmpty()) {
                $nol = $this->tetapkanNilaiNol();

                return [
                    'date' => $date,
                    'total_amount' => $nol,
                    'paid_amount' => $nol,
                    'unpaid_amount' => $nol,
                    'transaction_count' => 0,
                    'transactions' => $daftarTransaksi,
                ];
            }

            if (! $this->periksaStatusPembayaran($daftarTransaksi)) {
                throw new UnexpectedValueException('Status pembayaran transaksi tidak valid.');
            }

            $ringkasan = null;
            $this->hitungTotalPendapatan($daftarTransaksi, $ringkasan);

            if ($ringkasan === null) {
                throw new RuntimeException('Ringkasan rekapitulasi gagal dihitung.');
            }

            return [
                'date' => $date,
                ...$ringkasan,
                'transactions' => $daftarTransaksi,
            ];
        } catch (Throwable $exception) {
            throw new RekapPerhitunganException(
                'Perhitungan rekapitulasi gagal dilakukan. Silakan coba lagi.',
                previous: $exception,
            );
        }
    }

    /**
     * periksaStatusPembayaran(daftarTransaksi): bool
     *
     * @param  Collection<int, Transaksi>|array<int, Transaksi>  $daftarTransaksi
     */
    public function periksaStatusPembayaran(mixed $daftarTransaksi): bool
    {
        $transaksis = $daftarTransaksi instanceof Collection
            ? $daftarTransaksi
            : collect($daftarTransaksi);

        return $transaksis->every(fn (Transaksi $transaksi): bool => in_array(
            $transaksi->statusPembayaran,
            [Transaksi::STATUS_LUNAS, Transaksi::STATUS_BELUM_LUNAS],
            true,
        ));
    }

    /**
     * hitungTotalPendapatan(daftarTransaksi): decimal sebagai string dua digit.
     *
     * @param  Collection<int, Transaksi>|iterable<int, Transaksi>  $daftarTransaksi
     * @param  array{total_amount: string, paid_amount: string, unpaid_amount: string, transaction_count: int}|null  $ringkasan
     */
    public function hitungTotalPendapatan(mixed $daftarTransaksi, ?array &$ringkasan = null): string
    {
        $transaksis = $daftarTransaksi instanceof Collection
            ? $daftarTransaksi
            : new Collection(is_iterable($daftarTransaksi) ? iterator_to_array($daftarTransaksi) : []);

        $totalCents = 0;
        $paidCents = 0;
        $unpaidCents = 0;

        foreach ($transaksis as $transaksi) {
            $cents = Money::toCents((string) $transaksi->totalHarga);
            $totalCents += $cents;

            if ($transaksi->statusPembayaran === Transaksi::STATUS_LUNAS) {
                $paidCents += $cents;
            } elseif ($transaksi->statusPembayaran === Transaksi::STATUS_BELUM_LUNAS) {
                $unpaidCents += $cents;
            }
        }

        $totalAmount = Money::fromCents($totalCents);

        $ringkasan = [
            'total_amount' => $totalAmount,
            'paid_amount' => Money::fromCents($paidCents),
            'unpaid_amount' => Money::fromCents($unpaidCents),
            'transaction_count' => $transaksis->count(),
        ];

        return $totalAmount;
    }

    /**
     * tetapkanNilaiNol(): nilai uang nol.
     */
    public function tetapkanNilaiNol(): string
    {
        return '0.00';
    }

    /**
     * Normalisasi kunci item pesanan dari alias lama (menu_id/quantity) ke idMenu/jumlah.
     *
     * @param  array<int, mixed>  $itemPesanan
     * @return array<int, mixed>
     */
    private function normalizeOrderItems(array $itemPesanan): array
    {
        return collect($itemPesanan)->map(function (mixed $item): mixed {
            if (! is_array($item)) {
                return $item;
            }

            $mapped = $item;

            if (! array_key_exists('idMenu', $mapped) && array_key_exists('menu_id', $mapped)) {
                $mapped['idMenu'] = $mapped['menu_id'];
            }

            if (! array_key_exists('jumlah', $mapped) && array_key_exists('quantity', $mapped)) {
                $mapped['jumlah'] = $mapped['quantity'];
            }

            return $mapped;
        })->all();
    }
}
