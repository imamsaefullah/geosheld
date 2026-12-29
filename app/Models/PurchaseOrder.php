<?php

namespace App\Models;

use App\Support\NumberInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'po_no',
        'po_date',
        'customer_id',
        'customer_name',
        'customer_npwp',
        'customer_address',
        'ppn_rate',
        'subtotal',
        'dpp_amount',
        'ppn_amount',
        'total_amount',
        'signer_name',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'po_date' => 'date',
            'customer_id' => 'integer',
            'ppn_rate' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'dpp_amount' => 'decimal:2',
            'ppn_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     * @return HasMany<PurchaseOrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<ProformaInvoice, $this>
     */
    public function proformaInvoices(): HasMany
    {
        return $this->hasMany(ProformaInvoice::class)->orderBy('pi_date')->orderBy('id');
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderBy('invoice_date')->orderBy('id');
    }

    public function totalQuantity(): float
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return round((float) $items->sum(fn (PurchaseOrderItem $item) => (float) $item->quantity), 3);
    }

    public function summaryUnit(): string
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $units = $items->pluck('unit')->filter()->unique();

        return $units->count() === 1 ? (string) $units->first() : '';
    }

    public function ppnLabel(): string
    {
        return 'PPN '.NumberInput::format($this->ppn_rate, 2).'%';
    }

    public function hasLinkedDocuments(): bool
    {
        return $this->proformaInvoices()->exists() || $this->invoices()->exists();
    }
}
