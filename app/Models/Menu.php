<?php

namespace App\Models;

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
}
