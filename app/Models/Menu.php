<?php

namespace App\Models;

use App\Support\Money;
use Database\Factories\MenuFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Menu extends Model
{
    /** @use HasFactory<MenuFactory> */
    use HasFactory, SoftDeletes;

    public const KATEGORI_MAKANAN = 'Makanan';

    public const KATEGORI_MINUMAN = 'Minuman';

    /**
     * Nama kolom soft delete mengikuti struktur basis data (deletedAt).
     *
     * @var string
     */
    public const DELETED_AT = 'deletedAt';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'menu';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'idMenu';

    /**
     * Menu tidak memakai kolom created_at/updated_at pada struktur basis data.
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
        'nama',
        'harga',
        'kategori',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'deletedAt' => 'datetime',
        ];
    }

    /**
     * @return HasMany<DetailTransaksi, $this>
     */
    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'idMenu');
    }

    public function isUsedInTransactions(): bool
    {
        return $this->detailTransaksi()->exists();
    }

    /**
     * Ambil seluruh menu aktif (class diagram Menu).
     *
     * @return Collection<int, self>
     */
    public static function ambilSemuaMenu(): Collection
    {
        return self::query()
            ->orderBy('kategori')
            ->orderBy('nama')
            ->get();
    }

    /**
     * tambahMenu(nama, harga, kategori) : boolean (class diagram Menu).
     */
    public static function tambahMenu(string $nama, string $harga, string $kategori): bool
    {
        return (bool) self::create([
            'nama' => trim($nama),
            'harga' => Money::fromCents(Money::toCents($harga)),
            'kategori' => $kategori,
        ])->exists;
    }

    /**
     * ubahMenu(idMenu, nama, harga, kategori) : boolean (class diagram Menu).
     */
    public static function ubahMenu(int $idMenu, string $nama, string $harga, string $kategori): bool
    {
        return self::query()->findOrFail($idMenu)->update([
            'nama' => trim($nama),
            'harga' => Money::fromCents(Money::toCents($harga)),
            'kategori' => $kategori,
        ]);
    }

    /**
     * hapusMenu(idMenu) : boolean (class diagram Menu, soft delete).
     */
    public static function hapusMenu(int $idMenu): bool
    {
        $menu = self::query()->findOrFail($idMenu);

        if ($menu->isUsedInTransactions()) {
            return false;
        }

        return (bool) $menu->delete();
    }

    /**
     * simpanMenu(nama, harga, kategori) : boolean (sequence diagram UC-02).
     */
    public static function simpanMenu(string $nama, string $harga, string $kategori): bool
    {
        return self::tambahMenu($nama, $harga, $kategori);
    }

    /**
     * perbaruiMenu(idMenu, nama, harga, kategori) : boolean (sequence diagram UC-02).
     */
    public static function perbaruiMenu(int $idMenu, string $nama, string $harga, string $kategori): bool
    {
        return self::ubahMenu($idMenu, $nama, $harga, $kategori);
    }
}
