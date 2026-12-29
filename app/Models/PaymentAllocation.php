<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAllocation extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'payment_id',
        'invoice_id',
        'proforma_invoice_id',
        'amount',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_id' => 'integer',
            'invoice_id' => 'integer',
            'proforma_invoice_id' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<ProformaInvoice, $this>
     */
    public function proformaInvoice(): BelongsTo
    {
        return $this->belongsTo(ProformaInvoice::class);
    }

    public function isInvoice(): bool
    {
        return $this->invoice_id !== null;
    }

    public function isProformaInvoice(): bool
    {
        return $this->proforma_invoice_id !== null;
    }

    /**
     * Nilai target format "invoice:{id}" atau "pi:{id}".
     */
    public function targetKey(): string
    {
        return $this->isInvoice()
            ? 'invoice:'.$this->invoice_id
            : 'pi:'.$this->proforma_invoice_id;
    }

    public function targetLabel(): string
    {
        if ($this->invoice) {
            return 'Invoice '.$this->invoice->invoice_no;
        }

        if ($this->proformaInvoice) {
            return 'PI '.$this->proformaInvoice->pi_no;
        }

        return 'Dokumen terhapus';
    }
}
