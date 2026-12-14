<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Support\Money;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Klasse control Sistem pada class diagram.
 *
 * Mengorkestrasi seluruh operasi antarmuka (boundary) terhadap entity:
 * login, kelola menu, pemesanan, status pembayaran, riwayat, dan rekap.
 * Method di permukaan publik memakai nama diagram; implementasinya
 * mendelegasikan ke Akun/Menu/Transaksi/OrderService/PaymentService/ReportService
 * yang sudah ada agar logika tidak terduplikasi.
 */
class Sistem
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly PaymentService $paymentService,
        private readonly ReportService $reportService,
    ) {}

    /**
     * login(username, password)
     */
    public function login(string $username, string $password): ?Akun
    {
        $akun = Akun::periksaKecocokanAkun($username, $password);

        if ($akun === null) {
            return null;
        }

        Auth::login($akun);
        session()->regenerate();

        return $akun;
    }

    /**
     * logout(idAkun)
     */
    public function logout(int $idAkun): bool
    {
        if (Auth::id() !== $idAkun) {
            return false;
        }

        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return true;
    }

    /**
     * periksaKelengkapanData(username, password)
     */
    public function periksaKelengkapanData(string $username, string $password): bool
    {
        return trim($username) !== '' && $password !== '';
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
    public function tambahMenu(string $nama, string $harga, string $kategori): Menu
    {
        $this->validasiDataMenu($nama, $harga, $kategori);

        return Menu::create([
            'nama' => trim($nama),
            'harga' => Money::fromCents(Money::toCents($harga)),
            'kategori' => $kategori,
        ]);
    }

    /**
     * ubahMenu(idMenu, nama, harga, kategori)
     */
    public function ubahMenu(int $idMenu, string $nama, string $harga, string $kategori): bool
    {
        $this->validasiDataMenu($nama, $harga, $kategori);

        $menu = Menu::query()->findOrFail($idMenu);

        return $menu->update([
            'nama' => trim($nama),
            'harga' => Money::fromCents(Money::toCents($harga)),
            'kategori' => $kategori,
        ]);
    }

    /**
     * hapusMenu(idMenu)
     */
    public function hapusMenu(int $idMenu): bool
    {
        $menu = Menu::query()->findOrFail($idMenu);

        if ($menu->isUsedInTransactions()) {
            return false;
        }

        return (bool) $menu->delete();
    }

    /**
     * validasiDataMenu(nama, harga, kategori)
     */
    public function validasiDataMenu(string $nama, string $harga, string $kategori): bool
    {
        if (trim($nama) === '' || Money::toCents($harga) <= 0) {
            return false;
        }

        return in_array($kategori, [Menu::KATEGORI_MAKANAN, Menu::KATEGORI_MINUMAN], true);
    }

    /**
     * kirimPesanan(itemPesanan, noMeja)
     *
     * @param  array<int, array{idMenu: int, menu_id?: int, jumlah: int, quantity?: int}>  $itemPesanan
     */
    public function kirimPesanan(array $itemPesanan, int $noMeja): Transaksi
    {
        $this->validasiPesanan($itemPesanan);

        $items = collect($itemPesanan)->map(fn (array $item): array => [
            'menu_id' => (int) ($item['idMenu'] ?? $item['menu_id']),
            'quantity' => (int) ($item['jumlah'] ?? $item['quantity']),
        ])->all();

        return $this->orderService->createOrder(
            tableNumber: $noMeja,
            items: $items,
            createdBy: (int) Auth::id(),
        );
    }

    /**
     * validasiPesanan(itemPesanan): bool
     *
     * @param  array<int, mixed>  $itemPesanan
     */
    public function validasiPesanan(array $itemPesanan): bool
    {
        if ($itemPesanan === []) {
            return false;
        }

        return collect($itemPesanan)->every(function (mixed $item): bool {
            if (! is_array($item)) {
                return false;
            }

            $jumlah = (int) ($item['jumlah'] ?? $item['quantity'] ?? 0);
            $idMenu = (int) ($item['idMenu'] ?? $item['menu_id'] ?? 0);

            return $jumlah > 0 && $idMenu > 0;
        });
    }

    /**
     * hitungTotalHarga(itemPesanan): decimal sebagai string dua digit.
     *
     * @param  array<int, array{idMenu: int, menu_id?: int, jumlah: int, quantity?: int}>  $itemPesanan
     */
    public function hitungTotalHarga(array $itemPesanan): string
    {
        $menuIds = collect($itemPesanan)
            ->map(fn (array $item): int => (int) ($item['idMenu'] ?? $item['menu_id']))
            ->all();

        $menus = Menu::query()->whereIn('idMenu', $menuIds)->get()->keyBy('idMenu');

        $totalCents = 0;

        foreach ($itemPesanan as $item) {
            $idMenu = (int) ($item['idMenu'] ?? $item['menu_id']);
            $menu = $menus->get($idMenu);

            if ($menu === null) {
                continue;
            }

            $jumlah = (int) ($item['jumlah'] ?? $item['quantity'] ?? 0);
            $totalCents += Money::toCents(Money::mul((string) $menu->harga, $jumlah));
        }

        return Money::fromCents($totalCents);
    }

    /**
     * simpanPesanan(itemPesanan, noMeja)
     *
     * @param  array<int, array{idMenu: int, menu_id?: int, jumlah: int, quantity?: int}>  $itemPesanan
     */
    public function simpanPesanan(array $itemPesanan, int $noMeja): Transaksi
    {
        return $this->kirimPesanan($itemPesanan, $noMeja);
    }

    /**
     * ubahNomorMeja(idTransaksi, noMejaBaru)
     */
    public function ubahNomorMeja(string $idTransaksi, int $noMejaBaru): bool
    {
        $transaksi = $this->cariTransaksi($idTransaksi);

        return $this->orderService
            ->updateTableNumber($transaksi, $noMejaBaru)
            ->exists;
    }

    /**
     * ambilDaftarTransaksi(): List<Transaksi>
     *
     * @return Collection<int, Transaksi>
     */
    public function ambilDaftarTransaksi(): Collection
    {
        return Transaksi::query()
            ->with(['detailTransaksi.menu', 'akun'])
            ->latest('tanggal')
            ->get();
    }

    /**
     * ambilDetailTransaksi(idTransaksi): Transaksi
     */
    public function ambilDetailTransaksi(string $idTransaksi): Transaksi
    {
        return $this->cariTransaksi($idTransaksi)
            ->load(['detailTransaksi.menu', 'akun']);
    }

    /**
     * cariTransaksi(idTransaksi): Transaksi
     */
    public function cariTransaksi(string $idTransaksi): Transaksi
    {
        return Transaksi::query()->findOrFail($idTransaksi);
    }

    /**
     * ubahStatusPembayaran(idTransaksi, statusBaru)
     */
    public function ubahStatusPembayaran(string $idTransaksi, string $statusBaru): bool
    {
        $transaksi = $this->cariTransaksi($idTransaksi);

        $this->paymentService->updateStatus(
            transaksi: $transaksi,
            status: $statusBaru,
            changedBy: (int) Auth::id(),
        );

        return true;
    }

    /**
     * ambilRekapPendapatan(tanggal)
     *
     * @return array{date: string, total_amount: string, paid_amount: string, unpaid_amount: string, transaction_count: int}
     */
    public function ambilRekapPendapatan(string $tanggal): array
    {
        return $this->reportService->dailySummary($tanggal);
    }

    /**
     * periksaStatusPembayaran(daftarTransaksi): bool
     *
     * @param  Closure(Transaksi): mixed|Collection<int, Transaksi>|array<int, Transaksi>  $daftarTransaksi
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
     * @param  Collection<int, Transaksi>|array<int, Transaksi>  $daftarTransaksi
     */
    public function hitungTotalPendapatan(mixed $daftarTransaksi): string
    {
        $transaksis = $daftarTransaksi instanceof Collection
            ? $daftarTransaksi
            : collect($daftarTransaksi);

        $totalCents = $transaksis->reduce(
            fn (int $carry, Transaksi $transaksi): int => $carry + Money::toCents((string) $transaksi->totalHarga),
            0,
        );

        return Money::fromCents($totalCents);
    }

    /**
     * tetapkanNilaiNol(): nilai uang nol.
     */
    public function tetapkanNilaiNol(): string
    {
        return '0.00';
    }

    /**
     * Bantu: daftar detailTransaksi untuk satu transaksi (entity DetailTransaksi).
     *
     * @return Collection<int, DetailTransaksi>
     */
    public function ambilDetailTransaksiPerId(string $idTransaksi): Collection
    {
        return DetailTransaksi::query()
            ->with('menu')
            ->where('idTransaksi', $idTransaksi)
            ->get();
    }
}
