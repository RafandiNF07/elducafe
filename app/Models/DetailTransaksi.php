<?php

namespace App\Models;

use App\Support\Money;
use Database\Factories\DetailTransaksiFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailTransaksi extends Model
{
    /** @use HasFactory<DetailTransaksiFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'detailtransaksi';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'idDetail';

    /**
     * Detail transaksi tidak memakai kolom created_at/updated_at.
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
        'idMenu',
        'hargaSatuan',
        'jumlah',
        'subtotal',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hargaSatuan' => 'decimal:2',
            'jumlah' => 'integer',
            'subtotal' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Transaksi, $this>
     */
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'idTransaksi');
    }

    /**
     * @return BelongsTo<Menu, $this>
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'idMenu')->withTrashed();
    }

    /**
     * Hitung subtotal dari harga satuan dan jumlah (class diagram DetailTransaksi).
     */
    public function hitungSubtotal(): string
    {
        return Money::mul($this->hargaSatuan, $this->jumlah);
    }

    /**
     * simpanDetail(idTransaksi, idMenu, hargaSatuan, jumlah, subtotal) : boolean
     * (class diagram & sequence diagram DetailTransaksi).
     */
    public static function simpanDetail(
        string $idTransaksi,
        int $idMenu,
        string $hargaSatuan,
        int $jumlah,
        string $subtotal,
    ): bool {
        return (bool) self::create([
            'idTransaksi' => $idTransaksi,
            'idMenu' => $idMenu,
            'hargaSatuan' => Money::fromCents(Money::toCents($hargaSatuan)),
            'jumlah' => $jumlah,
            'subtotal' => Money::fromCents(Money::toCents($subtotal)),
        ])->exists;
    }

    /**
     * ambilDetail(idTransaksi) : List<DetailTransaksi> (class diagram & sequence diagram).
     *
     * @return Collection<int, self>
     */
    public static function ambilDetail(string $idTransaksi): Collection
    {
        return self::query()
            ->with('menu')
            ->where('idTransaksi', $idTransaksi)
            ->get();
    }
}
