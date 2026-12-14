<?php

namespace App\Models;

use App\Support\Money;
use Database\Factories\TransaksiFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Transaksi extends Model
{
    /** @use HasFactory<TransaksiFactory> */
    use HasFactory;

    public const STATUS_BELUM_LUNAS = 'Belum Lunas';

    public const STATUS_LUNAS = 'Lunas';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'transaksi';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'idTransaksi';

    /**
     * The primary key is a string code (mis. TRX001), not an auto increment.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Transaksi tidak memakai kolom created_at/updated_at pada struktur basis data.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'idTransaksi',
        'idAkun',
        'tanggal',
        'noMeja',
        'totalHarga',
        'statusPembayaran',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'noMeja' => 'integer',
            'totalHarga' => 'decimal:2',
        ];
    }

    /**
     * Generate the transaction code from the PostgreSQL sequence on insert.
     */
    protected static function booted(): void
    {
        static::creating(function (Transaksi $transaksi): void {
            $transaksi->idTransaksi ??= self::nextCode();
        });
    }

    /**
     * Generate the next transaction code from the PostgreSQL sequence.
     *
     * LPAD with a fixed width truncates values above 999 (1000 becomes 100),
     * so the width grows with the sequence value while keeping at least 3 digits.
     */
    private static function nextCode(): string
    {
        return DB::selectOne(
            "SELECT 'TRX' || LPAD(seq::text, GREATEST(3, length(seq::text)), '0') AS code
             FROM (SELECT nextval('transaction_code_seq') AS seq) AS sequence_value"
        )->code;
    }

    /**
     * @return HasMany<DetailTransaksi, $this>
     */
    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'idTransaksi');
    }

    /**
     * @return BelongsTo<Akun, $this>
     */
    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'idAkun');
    }

    /**
     * Ubah nomor meja tanpa menyentuh item, harga, atau total (class diagram Transaksi).
     */
    public static function ubahNomorMeja(string $idTransaksi, int $noMejaBaru): bool
    {
        return self::query()
            ->whereKey($idTransaksi)
            ->update(['noMeja' => $noMejaBaru]) > 0;
    }

    /**
     * Perbarui status pembayaran transaksi (class diagram & sequence diagram Transaksi).
     */
    public static function perbaruiStatusPembayaran(string $idTransaksi, string $statusBaru): bool
    {
        return self::query()
            ->whereKey($idTransaksi)
            ->update(['statusPembayaran' => $statusBaru]) > 0;
    }

    /**
     * perbaruiNomorMeja(idTransaksi, noMejaBaru) : boolean (sequence diagram UC-03).
     */
    public static function perbaruiNomorMeja(string $idTransaksi, int $noMejaBaru): bool
    {
        return self::query()
            ->whereKey($idTransaksi)
            ->update(['noMeja' => $noMejaBaru]) > 0;
    }

    /**
     * simpanTransaksi(idAkun, itemPesanan, noMeja, totalHarga) : boolean
     * (class diagram & sequence diagram Transaksi).
     *
     * @param  array<int, DetailTransaksi|array{idMenu: int, hargaSatuan: string, jumlah: int, subtotal: string}>  $itemPesanan
     */
    public static function simpanTransaksi(int $idAkun, array $itemPesanan, int $noMeja, string $totalHarga): bool
    {
        return DB::transaction(function () use ($idAkun, $itemPesanan, $noMeja, $totalHarga): bool {
            $transaksi = self::create([
                'idAkun' => $idAkun,
                'tanggal' => now('Asia/Jakarta'),
                'noMeja' => $noMeja,
                'totalHarga' => Money::fromCents(Money::toCents($totalHarga)),
                'statusPembayaran' => self::STATUS_BELUM_LUNAS,
            ]);

            foreach ($itemPesanan as $item) {
                $detail = $item instanceof DetailTransaksi
                    ? $item
                    : new DetailTransaksi($item);

                DetailTransaksi::simpanDetail(
                    idTransaksi: $transaksi->idTransaksi,
                    idMenu: (int) $detail->idMenu,
                    hargaSatuan: (string) $detail->hargaSatuan,
                    jumlah: (int) $detail->jumlah,
                    subtotal: (string) $detail->subtotal,
                );
            }

            return $transaksi->exists;
        });
    }

    /**
     * ambilSemuaTransaksi() : List<Transaksi> (class diagram & sequence diagram).
     *
     * @return Collection<int, self>
     */
    public static function ambilSemuaTransaksi(): Collection
    {
        return self::query()
            ->with(['detailTransaksi.menu', 'akun'])
            ->latest('tanggal')
            ->get();
    }

    /**
     * ambilDetailTransaksi(idTransaksi) : Transaksi (class diagram & sequence diagram).
     */
    public static function ambilDetailTransaksi(string $idTransaksi): self
    {
        return self::query()
            ->with(['detailTransaksi.menu', 'akun'])
            ->findOrFail($idTransaksi);
    }

    /**
     * cariTransaksi(idTransaksi) : Transaksi (class diagram & sequence diagram).
     */
    public static function cariTransaksi(string $idTransaksi): ?self
    {
        return self::query()->find($idTransaksi);
    }

    /**
     * ambilTransaksiByTanggal(tanggal) : List<Transaksi> (sequence diagram UC-06).
     *
     * @return Collection<int, self>
     */
    public static function ambilTransaksiByTanggal(DateTimeInterface|string $tanggal): Collection
    {
        $date = $tanggal instanceof DateTimeInterface
            ? $tanggal->format('Y-m-d')
            : $tanggal;

        return self::query()
            ->whereDate('tanggal', $date)
            ->get();
    }

    /**
     * Hitung total harga dari seluruh detail transaksi (class diagram Transaksi).
     */
    public function hitungTotalHarga(): string
    {
        $totalCents = $this->detailTransaksi->reduce(
            fn (int $carry, DetailTransaksi $detail): int => $carry + Money::toCents($detail->subtotal),
            0,
        );

        return Money::fromCents($totalCents);
    }

    #[Scope]
    protected function todayWib(Builder $query): void
    {
        $query->whereDate('tanggal', now('Asia/Jakarta')->toDateString());
    }

    #[Scope]
    protected function onDate(Builder $query, string $date): void
    {
        $query->whereDate('tanggal', $date);
    }

    #[Scope]
    protected function status(Builder $query, string $status): void
    {
        $query->where('statusPembayaran', $status);
    }
}
