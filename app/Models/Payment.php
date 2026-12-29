<?php

namespace App\Models;

use App\Support\NumberInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    public const METHOD_TRANSFER = 'transfer';

    public const METHOD_CASH = 'tunai';

    public const METHOD_GIRO = 'giro';

    public const METHOD_OTHER = 'lainnya';

    /**
     * Bank sumber mutasi / rekening masuk pembayaran.
     *
     * @var array<string, string>
     */
    public const BANKS = [
        'bca' => 'BCA',
        'bni' => 'BNI',
        'mandiri' => 'Mandiri',
        'bri' => 'BRI',
        'lainnya' => 'Bank Lain',
    ];

    /**
     * @var array<string, string>
     */
    public const METHODS = [
        self::METHOD_TRANSFER => 'Transfer Bank',
        self::METHOD_CASH => 'Tunai',
        self::METHOD_GIRO => 'Giro',
        self::METHOD_OTHER => 'Lainnya',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'payment_no',
        'payment_date',
        'customer_id',
        'customer_name',
        'bank_code',
        'method',
        'reference_no',
        'amount',
        'note',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'customer_id' => 'integer',
            'created_by' => 'integer',
            'amount' => 'decimal:2',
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
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<PaymentAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class)->orderBy('id');
    }

    public function bankLabel(): string
    {
        if (! $this->bank_code) {
            return '-';
        }

        return self::BANKS[$this->bank_code] ?? strtoupper($this->bank_code);
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? ucfirst((string) $this->method);
    }

    public function allocatedAmount(): float
    {
        $allocations = $this->relationLoaded('allocations') ? $this->allocations : $this->allocations()->get();

        return round((float) $allocations->sum('amount'), 2);
    }

    public function remainingAmount(): float
    {
        return round(max(0, (float) $this->amount - $this->allocatedAmount()), 2);
    }

    public function isFullyAllocated(): bool
    {
        return $this->remainingAmount() <= 0.004;
    }

    public function allocationStatusLabel(): string
    {
        $allocated = $this->allocatedAmount();

        if ($allocated <= 0.004) {
            return 'Belum dialokasikan';
        }

        return $this->isFullyAllocated()
            ? 'Teralokasi penuh'
            : 'Teralokasi sebagian';
    }

    public function summaryLine(): string
    {
        $allocations = $this->relationLoaded('allocations') ? $this->allocations : $this->allocations()->with(['invoice', 'proformaInvoice'])->get();

        if ($allocations->isEmpty()) {
            return 'Belum dialokasikan';
        }

        return $allocations->map(function (PaymentAllocation $allocation): string {
            $label = $allocation->invoice?->invoice_no ?? $allocation->proformaInvoice?->pi_no ?? 'Dokumen';
            $short = $allocation->invoice ? 'INV '.$label : 'PI '.$label;

            return $short.' (Rp '.NumberInput::rupiah($allocation->amount).')';
        })->implode(', ');
    }
}
