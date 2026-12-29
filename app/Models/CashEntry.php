<?php

namespace App\Models;

use App\Support\NumberInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashEntry extends Model
{
    public const TYPE_IN = 'in';

    public const TYPE_OUT = 'out';

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        self::TYPE_IN => 'Kas Masuk',
        self::TYPE_OUT => 'Kas Keluar',
    ];

    /**
     * @var array<string, string>
     */
    public const METHODS = Payment::METHODS;

    /**
     * @var array<string, string>
     */
    public const BANKS = Payment::BANKS;

    /**
     * Saran kategori untuk memudahkan input (tetap dapat diisi bebas).
     *
     * @var array<string, list<string>>
     */
    public const CATEGORY_SUGGESTIONS = [
        self::TYPE_IN => [
            'Pembayaran Customer',
            'Penjualan Tunai',
            'Modal Pemilik',
            'Pinjaman Masuk',
            'Pengembalian Dana',
            'Pendapatan Lain',
        ],
        self::TYPE_OUT => [
            'Pembelian Bahan',
            'Produksi',
            'Gaji Karyawan',
            'Operasional Kantor',
            'Transportasi',
            'Listrik & Air',
            'Sewa',
            'Biaya Bank',
            'Prive Pemilik',
            'Pengeluaran Lain',
        ],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'entry_no',
        'entry_date',
        'type',
        'category',
        'description',
        'amount',
        'method',
        'bank_code',
        'reference_no',
        'note',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'amount' => 'decimal:2',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isIn(): bool
    {
        return $this->type === self::TYPE_IN;
    }

    public function signedAmount(): float
    {
        $amount = round((float) $this->amount, 2);

        return $this->isIn() ? $amount : -$amount;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    public function typeBadgeClass(): string
    {
        return $this->isIn()
            ? 'bg-emerald-50 text-emerald-700'
            : 'bg-rose-50 text-rose-700';
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? ucfirst((string) $this->method);
    }

    public function bankLabel(): string
    {
        if (! $this->bank_code) {
            return '-';
        }

        return self::BANKS[$this->bank_code] ?? strtoupper((string) $this->bank_code);
    }

    public function amountFormatted(): string
    {
        return 'Rp '.NumberInput::rupiah((float) $this->amount);
    }
}
