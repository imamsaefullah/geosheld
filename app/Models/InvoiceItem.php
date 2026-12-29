<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'invoice_id',
        'stock_movement_id',
        'description',
        'quantity',
        'base_quantity',
        'base_unit',
        'unit',
        'conversion_unit',
        'conversion_factor',
        'unit_price',
        'line_total',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_id' => 'integer',
            'stock_movement_id' => 'integer',
            'quantity' => 'decimal:3',
            'base_quantity' => 'decimal:3',
            'conversion_factor' => 'decimal:3',
            'unit_price' => 'decimal:6',
            'line_total' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<StockMovement, $this>
     */
    public function stockMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class);
    }

    public function usesConversion(): bool
    {
        return $this->base_quantity !== null
            && $this->base_unit !== null
            && $this->conversion_unit !== null
            && $this->conversion_factor !== null
            && (float) $this->conversion_factor > 0;
    }
}
