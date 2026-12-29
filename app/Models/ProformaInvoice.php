<?php

namespace App\Models;

use App\Support\NumberInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProformaInvoice extends Model
{
    public const DEFAULT_BANK = 'bca';

    public const TAX_MODE_SPLIT = 'split';

    public const TAX_MODE_FULL = 'full';

    public const DOCUMENT_REGULAR = 'regular';

    public const DOCUMENT_PELUNASAN = 'pelunasan';

    /**
     * @var array<string, array{bank: string, account_no: string, account_name: string}>
     */
    public const BANKS = Invoice::BANKS;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'parent_pi_id',
        'document_type',
        'pi_no',
        'pi_date',
        'customer_id',
        'purchase_order_id',
        'customer_name',
        'customer_npwp',
        'customer_address',
        'po_no',
        'ppn_rate',
        'subtotal',
        'dpp_amount',
        'ppn_amount',
        'total_amount',
        'dp_percent',
        'dp_amount',
        'settlement_amount',
        'tax_invoice_mode',
        'signer_name',
        'bank_code',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pi_date' => 'date',
            'parent_pi_id' => 'integer',
            'customer_id' => 'integer',
            'purchase_order_id' => 'integer',
            'ppn_rate' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'dpp_amount' => 'decimal:2',
            'ppn_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'dp_percent' => 'decimal:2',
            'dp_amount' => 'decimal:2',
            'settlement_amount' => 'decimal:2',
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
     * @return BelongsTo<PurchaseOrder, $this>
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /**
     * @return BelongsTo<ProformaInvoice, $this>
     */
    public function parentPi(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_pi_id');
    }

    /**
     * @return HasOne<ProformaInvoice, $this>
     */
    public function pelunasanDocument(): HasOne
    {
        return $this->hasOne(self::class, 'parent_pi_id')
            ->where('document_type', self::DOCUMENT_PELUNASAN);
    }

    public function isPelunasanDocument(): bool
    {
        return $this->document_type === self::DOCUMENT_PELUNASAN || $this->parent_pi_id !== null;
    }

    /**
     * Invoice yang menjadi tujuan pembayaran untuk tahap PI ini.
     * Bila tahap sudah ditagihkan lewat Invoice, pembayaran harus masuk ke Invoice tersebut.
     */
    public function paymentInvoice(): ?Invoice
    {
        if ($this->isPelunasanDocument()) {
            $parent = $this->relationLoaded('parentPi') ? $this->parentPi : $this->parentPi()->first();

            if (! $parent) {
                return null;
            }

            $invoices = $parent->relationLoaded('invoices') ? $parent->invoices : $parent->invoices()->get();

            return $invoices->first(fn (Invoice $invoice) => in_array($invoice->invoice_type, [Invoice::TYPE_FULL, Invoice::TYPE_SETTLEMENT], true));
        }

        $invoices = $this->relationLoaded('invoices') ? $this->invoices : $this->invoices()->get();

        $full = $invoices->firstWhere('invoice_type', Invoice::TYPE_FULL);

        if ($full) {
            return $full;
        }

        if ($this->isSplitBilling()) {
            return $invoices->firstWhere('invoice_type', Invoice::TYPE_DP);
        }

        return $invoices->first();
    }

    /**
     * @return HasMany<ProformaInvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ProformaInvoiceItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderBy('invoice_date')->orderBy('id');
    }

    /**
     * @return HasMany<TaxInvoice, $this>
     */
    public function taxInvoices(): HasMany
    {
        return $this->hasMany(TaxInvoice::class)->orderBy('tax_invoice_date')->orderBy('id');
    }

    /**
     * Alokasi pembayaran yang langsung ditujukan ke PI (sebelum / tanpa invoice).
     *
     * @return HasMany<PaymentAllocation, $this>
     */
    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function directPaidAmount(): float
    {
        $allocations = $this->relationLoaded('paymentAllocations')
            ? $this->paymentAllocations
            : $this->paymentAllocations()->get();

        return round((float) $allocations->sum('amount'), 2);
    }

    public function invoicePaidAmount(): float
    {
        $invoices = $this->relationLoaded('invoices')
            ? $this->invoices
            : $this->invoices()->with('paymentAllocations')->get();

        return round((float) $invoices->sum(fn (Invoice $invoice) => $invoice->paidAmount()), 2);
    }

    public function ownPaidAmount(): float
    {
        return round(min((float) $this->total_amount, $this->directPaidAmount() + $this->invoicePaidAmount()), 2);
    }

    /**
     * Pembayaran milik PI ini (langsung + via invoice miliknya), opsional mengabaikan satu pembayaran.
     */
    public function ownPaidAmountExcluding(?int $ignorePaymentId = null): float
    {
        if ($ignorePaymentId === null) {
            return $this->ownPaidAmount();
        }

        $direct = (float) PaymentAllocation::query()
            ->where('proforma_invoice_id', $this->id)
            ->where('payment_id', '!=', $ignorePaymentId)
            ->sum('amount');

        $viaInvoices = (float) PaymentAllocation::query()
            ->whereHas('invoice', fn ($query) => $query->where('proforma_invoice_id', $this->id))
            ->where('payment_id', '!=', $ignorePaymentId)
            ->sum('amount');

        return round(min((float) $this->total_amount, $direct + $viaInvoices), 2);
    }

    public function pelunasanPaidAmount(): float
    {
        if ($this->isPelunasanDocument()) {
            return 0.0;
        }

        $child = $this->relationLoaded('pelunasanDocument')
            ? $this->pelunasanDocument
            : $this->pelunasanDocument()->first();

        if (! $child) {
            return 0.0;
        }

        return round(min((float) $child->settlement_amount, $child->ownPaidAmount()), 2);
    }

    public function paidAmount(): float
    {
        if ($this->isPelunasanDocument()) {
            return $this->documentPaidAmount();
        }

        return round(min((float) $this->total_amount, $this->ownPaidAmount() + $this->pelunasanPaidAmount()), 2);
    }

    /**
     * Sisa tagihan untuk target alokasi pembayaran pada dokumen PI ini.
     * PI DP dan PI Pelunasan berbagi nilai kesepakatan tanpa dihitung dua kali.
     */
    public function targetRemainingAmount(?int $ignorePaymentId = null): float
    {
        $ownPaid = $this->ownPaidAmountExcluding($ignorePaymentId);

        if ($this->isPelunasanDocument()) {
            $parent = $this->relationLoaded('parentPi') ? $this->parentPi : $this->parentPi()->first();
            $parentPaid = $parent ? $parent->ownPaidAmountExcluding($ignorePaymentId) : 0.0;
            $dealPaid = $parentPaid + $ownPaid;
            $dp = $parent ? round((float) $parent->dp_amount, 2) : round((float) $this->dp_amount, 2);

            return round(max(0, (float) $this->settlement_amount - max(0, $dealPaid - $dp)), 2);
        }

        $child = $this->relationLoaded('pelunasanDocument')
            ? $this->pelunasanDocument
            : $this->pelunasanDocument()->first();

        if ($child) {
            $dealPaid = $ownPaid + $child->ownPaidAmountExcluding($ignorePaymentId);
            $dp = round((float) $this->dp_amount, 2);

            return round(max(0, $dp - min($dp, $dealPaid)), 2);
        }

        return round(max(0, (float) $this->total_amount - $ownPaid), 2);
    }

    public function payableTotalAmount(): float
    {
        return $this->isPelunasanDocument()
            ? round((float) $this->settlement_amount, 2)
            : round((float) $this->total_amount, 2);
    }

    public function remainingAmount(): float
    {
        return round(max(0, $this->payableTotalAmount() - $this->paidAmount()), 2);
    }

    public function paymentStatusLabel(): string
    {
        $paid = $this->paidAmount();
        $total = $this->payableTotalAmount();

        if ($paid <= 0.004) {
            return 'Belum Dibayar';
        }

        return $paid + 0.004 >= $total ? 'Lunas' : 'Dibayar Sebagian';
    }

    public function paymentStatusBadgeClass(): string
    {
        $paid = $this->paidAmount();
        $total = $this->payableTotalAmount();

        if ($paid <= 0.004) {
            return 'bg-amber-50 text-amber-700';
        }

        return $paid + 0.004 >= $total
            ? 'bg-emerald-50 text-emerald-700'
            : 'bg-sky-50 text-sky-700';
    }

    /**
     * PI reguler dengan DP sebagian dapat dicetak sebagai PI DP lalu diterbitkan PI Pelunasan terpisah.
     */
    public function isSplitBilling(): bool
    {
        if ($this->isPelunasanDocument()) {
            return false;
        }

        $total = round((float) $this->total_amount, 2);
        $dp = round((float) $this->dp_amount, 2);

        return (float) $this->dp_percent > 0 && $dp > 0 && $dp < $total;
    }

    /**
     * Nilai dokumen ini dalam daftar/laporan: PI DP memakai nominal DP, PI Pelunasan memakai sisa pelunasan.
     */
    public function documentTotalAmount(): float
    {
        if ($this->isPelunasanDocument()) {
            return round((float) $this->settlement_amount, 2);
        }

        if ($this->isSplitBilling()) {
            return round((float) $this->dp_amount, 2);
        }

        return round((float) $this->total_amount, 2);
    }

    public function documentPaidAmount(): float
    {
        $total = $this->documentTotalAmount();

        if ($this->isPelunasanDocument()) {
            $parent = $this->relationLoaded('parentPi') ? $this->parentPi : $this->parentPi()->first();
            $dealPaid = ($parent ? $parent->ownPaidAmount() : 0.0) + $this->ownPaidAmount();
            $paid = max(0.0, $dealPaid - (float) $this->dp_amount);

            return round(min($total, $paid), 2);
        }

        if ($this->isSplitBilling()) {
            return round(min($total, $this->paidAmount()), 2);
        }

        return round(min($total, $this->ownPaidAmount()), 2);
    }

    public function documentRemainingAmount(): float
    {
        return round(max(0, $this->documentTotalAmount() - $this->documentPaidAmount()), 2);
    }

    /**
     * Ringkasan satu dokumen PI (DP, pelunasan, atau PI penuh) untuk daftar PI dan laporan.
     *
     * @return array{key: string, label: string, badge: string, total: float, paid: float, remaining: float, status_key: string, status_label: string, status_badge_class: string, url: string}
     */
    public function documentSummary(): array
    {
        if ($this->isPelunasanDocument()) {
            $key = 'pelunasan';
            $label = 'PI Pelunasan '.$this->settlementPercentLabel();
            $badge = 'Pelunasan '.$this->settlementPercentLabel();
            $url = route('proforma-invoices.pelunasan', $this);
        } elseif ($this->isSplitBilling()) {
            $key = 'dp';
            $label = 'PI DP '.$this->dpPercentLabel();
            $badge = 'DP '.$this->dpPercentLabel();
            $url = route('proforma-invoices.show', $this);
        } else {
            $key = 'full';
            $label = 'PI';
            $badge = (float) $this->dp_percent > 0 ? 'DP '.$this->dpPercentLabel() : 'Penuh';
            $url = route('proforma-invoices.show', $this);
        }

        $summary = $this->makeBillingStage(
            $key,
            $label,
            $badge,
            $this->documentTotalAmount(),
            $this->documentPaidAmount(),
        );
        $summary['url'] = $url;

        return $summary;
    }

    /**
     * @return array{key: string, label: string, badge: string, total: float, paid: float, remaining: float, status_key: string, status_label: string, status_badge_class: string}
     */
    private function makeBillingStage(string $key, string $label, string $badge, float $total, float $paid): array
    {
        $total = round($total, 2);
        $paid = round(min($total, max(0, $paid)), 2);

        if ($paid <= 0.004) {
            $statusKey = 'unpaid';
            $statusLabel = 'Belum Dibayar';
            $badgeClass = 'bg-amber-50 text-amber-700';
        } elseif ($paid + 0.004 >= $total) {
            $statusKey = 'paid';
            $statusLabel = 'Lunas';
            $badgeClass = 'bg-emerald-50 text-emerald-700';
        } else {
            $statusKey = 'partial';
            $statusLabel = 'Dibayar Sebagian';
            $badgeClass = 'bg-sky-50 text-sky-700';
        }

        return [
            'key' => $key,
            'label' => $label,
            'badge' => $badge,
            'total' => $total,
            'paid' => $paid,
            'remaining' => round(max(0, $total - $paid), 2),
            'status_key' => $statusKey,
            'status_label' => $statusLabel,
            'status_badge_class' => $badgeClass,
        ];
    }

    public function totalQuantity(): float
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return round((float) $items->sum(fn (ProformaInvoiceItem $item) => (float) $item->quantity), 3);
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

    public function dpPercentLabel(): string
    {
        return NumberInput::format($this->dp_percent, 2).'%';
    }

    public function settlementPercent(): float
    {
        return round(max(0, 100 - (float) $this->dp_percent), 2);
    }

    public function settlementPercentLabel(): string
    {
        return NumberInput::format($this->settlementPercent(), 2).'%';
    }

    public function taxModeLabel(): string
    {
        return $this->tax_invoice_mode === self::TAX_MODE_FULL
            ? 'FK Full (satu faktur)'
            : 'FK Split (DP + Pelunasan)';
    }

    /**
     * @return array{bank: string, account_no: string, account_name: string}
     */
    public function bankAccount(): array
    {
        return self::BANKS[$this->bank_code] ?? self::BANKS[self::DEFAULT_BANK];
    }

    public function hasInvoiceType(string $type): bool
    {
        $invoices = $this->relationLoaded('invoices') ? $this->invoices : $this->invoices()->get();

        return $invoices->contains(fn (Invoice $invoice) => $invoice->invoice_type === $type);
    }

    public function hasTaxInvoiceType(string $type): bool
    {
        $taxInvoices = $this->relationLoaded('taxInvoices') ? $this->taxInvoices : $this->taxInvoices()->get();

        return $taxInvoices->contains(fn (TaxInvoice $taxInvoice) => $taxInvoice->type === $type);
    }

    public function hasAnyDocuments(): bool
    {
        $hasInvoices = array_key_exists('invoices_count', $this->attributes)
            ? (int) $this->attributes['invoices_count'] > 0
            : ($this->relationLoaded('invoices') ? $this->invoices->isNotEmpty() : $this->invoices()->exists());

        if ($hasInvoices) {
            return true;
        }

        $hasTaxInvoices = array_key_exists('tax_invoices_count', $this->attributes)
            ? (int) $this->attributes['tax_invoices_count'] > 0
            : ($this->relationLoaded('taxInvoices') ? $this->taxInvoices->isNotEmpty() : $this->taxInvoices()->exists());

        if ($hasTaxInvoices) {
            return true;
        }

        if ($this->isPelunasanDocument()) {
            return false;
        }

        return $this->relationLoaded('pelunasanDocument')
            ? $this->pelunasanDocument !== null
            : $this->pelunasanDocument()->exists();
    }

    /**
     * Alokasi nilai PI untuk Invoice / Faktur Pajak tahap tertentu.
     * Nilai pelunasan selalu dihitung dari sisa agar total DP + pelunasan tepat.
     *
     * @return array{subtotal: float, dpp_amount: float, ppn_amount: float, total_amount: float, percent: float}
     */
    public function allocationFor(string $type): array
    {
        $subtotal = (float) $this->subtotal;
        $dpp = (float) $this->dpp_amount;
        $ppn = (float) $this->ppn_amount;
        $total = (float) $this->total_amount;

        if ($type === TaxInvoice::TYPE_FULL || $type === Invoice::TYPE_FULL) {
            return [
                'subtotal' => round($subtotal, 2),
                'dpp_amount' => round($dpp, 2),
                'ppn_amount' => round($ppn, 2),
                'total_amount' => round($total, 2),
                'percent' => 100.0,
            ];
        }

        $dpPercent = round((float) $this->dp_percent, 2);

        if ($type === TaxInvoice::TYPE_DP || $type === Invoice::TYPE_DP) {
            $dpTotal = round($total * $dpPercent / 100, 2);
            $dpSubtotal = round($subtotal * $dpPercent / 100, 2);
            $dpDpp = round($dpp * $dpPercent / 100, 2);
            // PPN DP dihitung dari total DP dikurangi subtotal DP agar tidak terjadi selisih pembulatan.
            $dpPpn = round($dpTotal - $dpSubtotal, 2);

            return [
                'subtotal' => $dpSubtotal,
                'dpp_amount' => $dpDpp,
                'ppn_amount' => $dpPpn,
                'total_amount' => $dpTotal,
                'percent' => $dpPercent,
            ];
        }

        $dp = $this->allocationFor(TaxInvoice::TYPE_DP);

        return [
            'subtotal' => round($subtotal - $dp['subtotal'], 2),
            'dpp_amount' => round($dpp - $dp['dpp_amount'], 2),
            'ppn_amount' => round($ppn - $dp['ppn_amount'], 2),
            'total_amount' => round($total - $dp['total_amount'], 2),
            'percent' => round(100 - $dpPercent, 2),
        ];
    }

    public function invoiceSummaryDescription(string $type): string
    {
        if ($type === Invoice::TYPE_DP) {
            return 'Uang Muka (DP '.$this->dpPercentLabel().') — PI '.$this->pi_no.' (rincian barang sesuai PI)';
        }

        if ($type === Invoice::TYPE_SETTLEMENT) {
            return 'Pelunasan ('.$this->settlementPercentLabel().') — PI '.$this->pi_no.' (rincian barang sesuai PI)';
        }

        return 'Penuh — PI '.$this->pi_no;
    }
}
