<?php

namespace App\Models;

use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    public const STATUS_BELUM_LUNAS = 'Belum Lunas';

    public const STATUS_LUNAS = 'Lunas';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'table_number',
        'transaction_date',
        'total_amount',
        'payment_status',
        'created_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'table_number' => 'integer',
            'total_amount' => 'integer',
        ];
    }

    /**
     * Generate the transaction code from the PostgreSQL sequence on insert.
     */
    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction): void {
            $transaction->code ??= self::nextCode();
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
     * @return HasMany<TransactionItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<PaymentStatusHistory, $this>
     */
    public function paymentStatusHistories(): HasMany
    {
        return $this->hasMany(PaymentStatusHistory::class);
    }

    #[Scope]
    protected function todayWib(Builder $query): void
    {
        $query->where('transaction_date', now('Asia/Jakarta')->toDateString());
    }

    #[Scope]
    protected function onDate(Builder $query, string $date): void
    {
        $query->where('transaction_date', $date);
    }

    #[Scope]
    protected function status(Builder $query, string $status): void
    {
        $query->where('payment_status', $status);
    }
}
