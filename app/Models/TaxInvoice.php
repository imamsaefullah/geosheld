<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxInvoice extends Model
{
    public const TYPE_DP = 'dp';

    public const TYPE_SETTLEMENT = 'pelunasan';

    public const TYPE_FULL = 'full';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'proforma_invoice_id',
        'invoice_id',
        'type',
        'tax_invoice_no',
        'tax_invoice_date',
        'customer_npwp',
        'dpp_amount',
        'ppn_amount',
        'total_amount',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tax_invoice_date' => 'date',
            'dpp_amount' => 'decimal:2',
            'ppn_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<ProformaInvoice, $this>
     */
    public function proformaInvoice(): BelongsTo
    {
        return $this->belongsTo(ProformaInvoice::class);
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_DP => 'Faktur Pajak DP',
            self::TYPE_SETTLEMENT => 'Faktur Pajak Pelunasan',
            self::TYPE_FULL => 'Faktur Pajak Full',
            default => 'Faktur Pajak',
        };
    }
}
