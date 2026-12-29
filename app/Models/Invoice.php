<?php

namespace App\Models;

use App\Support\NumberInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    public const DEFAULT_BANK = 'bca';

    /**
     * Rekening penerimaan pembayaran yang dapat dipilih pada invoice.
     *
     * @var array<string, array{bank: string, account_no: string, account_name: string}>
     */
    public const BANKS = [
        'bca' => [
            'bank' => 'BCA',
            'account_no' => '492 3000049',
            'account_name' => 'PT. SAN CHUAN PACKING INDONESIA',
        ],
        'bni' => [
            'bank' => 'BNI',
            'account_no' => '6688558822',
            'account_name' => 'PT. SAN CHUAN PACKING INDONESIA',
        ],
    ];

    public const TYPE_FULL = 'full';

    public const TYPE_DP = 'dp';

    public const TYPE_SETTLEMENT = 'pelunasan';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PARTIAL = 'partial';

    public const PAYMENT_PAID = 'paid';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'proforma_invoice_id',
        'invoice_no',
        'invoice_type',
        'term_percent',
        'invoice_date',
        'customer_id',
        'purchase_order_id',
        'customer_name',
        'customer_npwp',
        'customer_address',
        'po_no',
        'pi_no',
        'delivery_note_no',
        'ppn_rate',
        'subtotal',
        'dpp_amount',
        'ppn_amount',
        'total_amount',
        'signer_name',
        'bank_code',
        'payment_status',
        'paid_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'paid_at' => 'date',
            'proforma_invoice_id' => 'integer',
            'customer_id' => 'integer',
            'purchase_order_id' => 'integer',
            'ppn_rate' => 'decimal:2',
            'term_percent' => 'decimal:2',
            'subtotal' => 'decimal:2',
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
     * @return BelongsTo<PurchaseOrder, $this>
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /**
     * @return HasMany<TaxInvoice, $this>
     */
    public function taxInvoices(): HasMany
    {
        return $this->hasMany(TaxInvoice::class)->orderBy('tax_invoice_date')->orderBy('id');
    }

    /**
     * @return HasMany<PaymentAllocation, $this>
     */
    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function isDerivedFromPi(): bool
    {
        return $this->proforma_invoice_id !== null && $this->invoice_type !== self::TYPE_FULL;
    }

    public function typeLabel(): string
    {
        if ($this->invoice_type === self::TYPE_DP) {
            return 'Invoice DP'.($this->term_percent !== null ? ' '.NumberInput::format($this->term_percent, 2).'%' : '');
        }

        if ($this->invoice_type === self::TYPE_SETTLEMENT) {
            return 'Invoice Pelunasan'.($this->term_percent !== null ? ' '.NumberInput::format($this->term_percent, 2).'%' : '');
        }

        return 'Invoice Penuh';
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            self::PAYMENT_PAID => 'Lunas',
            self::PAYMENT_PARTIAL => 'Dibayar Sebagian',
            default => 'Belum Bayar',
        };
    }

    public function paymentStatusBadgeClass(): string
    {
        return match ($this->payment_status) {
            self::PAYMENT_PAID => 'bg-emerald-50 text-emerald-700',
            self::PAYMENT_PARTIAL => 'bg-sky-50 text-sky-700',
            default => 'bg-amber-50 text-amber-700',
        };
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_PAID;
    }

    public function isPartiallyPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_PARTIAL;
    }

    public function paidAmount(): float
    {
        $allocations = $this->relationLoaded('paymentAllocations')
            ? $this->paymentAllocations
            : $this->paymentAllocations()->get();

        return round((float) $allocations->sum('amount'), 2);
    }

    public function remainingAmount(): float
    {
        return round(max(0, (float) $this->total_amount - $this->paidAmount()), 2);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Total kuantitas seluruh baris barang.
     */
    public function totalQuantity(): float
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return round((float) $items->sum(fn (InvoiceItem $item) => (float) $item->quantity), 3);
    }

    /**
     * Satuan pada baris TOTAL bila seluruh barang memakai satuan yang sama.
     */
    public function summaryUnit(): string
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $units = $items->pluck('unit')->filter()->unique();

        return $units->count() === 1 ? (string) $units->first() : '';
    }

    /**
     * Label tarif PPN sesuai nilai invoice, mis. "PPN 12%".
     */
    public function ppnLabel(): string
    {
        return 'PPN '.NumberInput::format($this->ppn_rate, 2).'%';
    }

    /**
     * Data rekening penerimaan yang dipilih untuk invoice ini.
     *
     * @return array{bank: string, account_no: string, account_name: string}
     */
    public function bankAccount(): array
    {
        return self::BANKS[$this->bank_code] ?? self::BANKS[self::DEFAULT_BANK];
    }
}
