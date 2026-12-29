<?php

namespace App\Models;

use Database\Factories\StockMovementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockMovement extends Model
{
    /** @use HasFactory<StockMovementFactory> */
    use HasFactory;

    public const TYPE_IN = 'in';

    public const TYPE_OUT = 'out';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_PRODUCTION = 'production';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'item_id',
        'customer_id',
        'source',
        'type',
        'quantity',
        'reference_no',
        'note',
        'idempotency_key',
        'moved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'item_id' => 'integer',
            'customer_id' => 'integer',
            'quantity' => 'integer',
            'moved_at' => 'datetime',
            'cancelled_by' => 'integer',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Baris invoice yang memakai mutasi ini sebagai referensi surat jalan.
     *
     * @return HasOne<InvoiceItem, $this>
     */
    public function invoiceItem(): HasOne
    {
        return $this->hasOne(InvoiceItem::class);
    }

    /**
     * Hanya mutasi yang masih berlaku (belum dibatalkan).
     *
     * @param  Builder<StockMovement>  $query
     * @return Builder<StockMovement>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('cancelled_at');
    }

    public function isIn(): bool
    {
        return $this->type === self::TYPE_IN;
    }

    public function isProduction(): bool
    {
        return $this->source === self::SOURCE_PRODUCTION;
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }
}
