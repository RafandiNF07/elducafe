<?php

namespace App\Models;

use Database\Factories\AkunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class Akun extends Authenticatable
{
    /** @use HasFactory<AkunFactory> */
    use HasFactory;

    public const PERAN_OWNER = 'Owner';

    public const PERAN_PEGAWAI = 'Pegawai';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'akun';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'idAkun';

    /**
     * Akun tidak memakai kolom created_at/updated_at pada struktur basis data.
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
        'username',
        'password',
        'peran',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasMany<Transaksi, $this>
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'idAkun');
    }

    public function isOwner(): bool
    {
        return $this->peran === self::PERAN_OWNER;
    }

    public function isPegawai(): bool
    {
        return $this->peran === self::PERAN_PEGAWAI;
    }

    /**
     * Periksa kecocokan username dan password akun (class diagram Akun).
     */
    public static function periksaKecocokanAkun(string $username, string $password): ?self
    {
        $akun = self::query()->where('username', $username)->first();

        if ($akun === null || ! Hash::check($password, $akun->password)) {
            return null;
        }

        return $akun;
    }

    /**
     * Akhiri sesi akun yang sedang aktif (class diagram Akun).
     */
    public static function akhiriSesi(int $idAkun): bool
    {
        if ((int) Auth::id() !== $idAkun) {
            return false;
        }

        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return true;
    }
}
