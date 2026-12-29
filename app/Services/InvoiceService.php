<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\ProformaInvoice;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public const NUMBER_CODE = 'SCPD';

    public const DEFAULT_SIGNER = 'CHEN DAXI';

    public const DEFAULT_PPN_RATE = 12.0;

    /**
     * @var array<int, string>
     */
    private const ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public function __construct(private readonly PaymentService $paymentService) {}

    /**
     * Pratinjau nomor invoice berikutnya untuk tanggal tertentu.
     */
    public function previewNextNumber(\DateTimeInterface|string|null $date = null): string
    {
        $date = $this->resolveDate($date);
        $numbers = Invoice::query()
            ->where('invoice_no', 'like', $this->numberLikePattern($date))
            ->pluck('invoice_no')
            ->all();

        return $this->formatNumber($this->highestSequence($numbers, $date) + 1, $date);
    }

    /**
     * Simpan invoice baru beserta barang dan total yang dihitung ulang di server.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Invoice
    {
        return DB::transaction(function () use ($data): Invoice {
            $date = $this->resolveDate($data['invoice_date'] ?? null);
            $invoiceNo = trim((string) ($data['invoice_no'] ?? ''));
            $pi = null;
            $type = Invoice::TYPE_FULL;
            $termPercent = null;

            if ($invoiceNo === '') {
                $invoiceNo = $this->nextNumber($date);
            }

            if (filled($data['proforma_invoice_id'] ?? null)) {
                $pi = ProformaInvoice::query()
                    ->whereKey((int) $data['proforma_invoice_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $pi) {
                    throw ValidationException::withMessages([
                        'proforma_invoice_id' => 'PI yang dipilih tidak ditemukan.',
                    ]);
                }

                $type = (string) ($data['invoice_type'] ?? Invoice::TYPE_FULL);

                if (! in_array($type, [Invoice::TYPE_FULL, Invoice::TYPE_DP, Invoice::TYPE_SETTLEMENT], true)) {
                    throw ValidationException::withMessages([
                        'invoice_type' => 'Jenis invoice dari PI tidak valid.',
                    ]);
                }

                $this->ensurePiInvoiceAllowed($pi, $type);
                $data = $this->applyPiHeader($data, $pi);

                if ($type === Invoice::TYPE_FULL) {
                    $items = $this->preparePiInvoiceItems($pi);
                    $totals = $this->calculate($items, (float) $pi->ppn_rate);
                    $totals['amounts'] = [
                        'ppn_rate' => round((float) $pi->ppn_rate, 2),
                        'subtotal' => round((float) $pi->subtotal, 2),
                        'dpp_amount' => round((float) $pi->dpp_amount, 2),
                        'ppn_amount' => round((float) $pi->ppn_amount, 2),
                        'total_amount' => round((float) $pi->total_amount, 2),
                    ];
                    $termPercent = 100.0;
                } else {
                    $allocation = $pi->allocationFor($type);
                    $totals = [
                        'items' => [$this->derivedPiItem($pi, $type, $allocation)],
                        'amounts' => [
                            'ppn_rate' => round((float) $pi->ppn_rate, 2),
                            'subtotal' => $allocation['subtotal'],
                            'dpp_amount' => $allocation['dpp_amount'],
                            'ppn_amount' => $allocation['ppn_amount'],
                            'total_amount' => $allocation['total_amount'],
                        ],
                    ];
                    $termPercent = $allocation['percent'];
                }
            } else {
                $customerId = filled($data['customer_id'] ?? null) ? (int) $data['customer_id'] : null;
                $items = $this->prepareSourceItems($data['items'] ?? [], null, $customerId);

                if (blank($data['delivery_note_no'] ?? null)) {
                    $deliveryNoteNo = collect($items)->pluck('source_delivery_note_no')->filter()->first();
                    if ($deliveryNoteNo) {
                        $data['delivery_note_no'] = $deliveryNoteNo;
                    }
                }

                if ($customerId === null) {
                    $customerId = collect($items)->pluck('source_customer_id')->filter()->first();
                    if ($customerId) {
                        $data['customer_id'] = $customerId;
                    }
                }

                $totals = $this->calculate($items, (float) ($data['ppn_rate'] ?? self::DEFAULT_PPN_RATE));
            }

            $payment = $this->paymentAttributes($data) ?: [
                'payment_status' => Invoice::PAYMENT_UNPAID,
                'paid_at' => null,
            ];

            $invoice = Invoice::query()->create(array_merge(
                $this->headerAttributes($data),
                [
                    'proforma_invoice_id' => $pi?->id,
                    'invoice_no' => $invoiceNo,
                    'invoice_type' => $type,
                    'term_percent' => $termPercent,
                    'invoice_date' => $date->toDateString(),
                ],
                $payment,
                $totals['amounts'],
            ));

            $this->syncItems($invoice, $totals['items']);

            if ($pi) {
                // Pembayaran yang sebelumnya dialokasikan langsung ke PI dipindahkan ke invoice ini.
                $this->paymentService->allocatePiCreditToInvoice($pi, $invoice);
            }

            if (($payment['payment_status'] ?? null) === Invoice::PAYMENT_PAID) {
                // Kompatibilitas input lama: status Lunas pada form invoice tetap membuat catatan pembayaran.
                $this->paymentService->quickPayInvoice($invoice, $payment['paid_at'] ?? null);
            } else {
                $this->paymentService->refreshInvoiceStatus($invoice);
            }

            return $invoice->load('items');
        });
    }

    /**
     * Perbarui invoice dan ganti seluruh baris barangnya.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data): Invoice {
            $lockedInvoice = Invoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            $date = $this->resolveDate($data['invoice_date'] ?? null);
            $invoiceNo = trim((string) ($data['invoice_no'] ?? ''));

            if ($invoiceNo === '') {
                $invoiceNo = $lockedInvoice->invoice_no;
            }

            if ($lockedInvoice->isDerivedFromPi()) {
                $pi = ProformaInvoice::query()
                    ->whereKey($lockedInvoice->proforma_invoice_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $data = $this->applyPiHeader($data, $pi);
                $allocation = $pi->allocationFor($lockedInvoice->invoice_type);
                $totals = [
                    'items' => [$this->derivedPiItem($pi, $lockedInvoice->invoice_type, $allocation)],
                    'amounts' => [
                        'ppn_rate' => round((float) $pi->ppn_rate, 2),
                        'subtotal' => $allocation['subtotal'],
                        'dpp_amount' => $allocation['dpp_amount'],
                        'ppn_amount' => $allocation['ppn_amount'],
                        'total_amount' => $allocation['total_amount'],
                    ],
                ];
            } else {
                $customerId = filled($data['customer_id'] ?? null) ? (int) $data['customer_id'] : null;
                $items = $this->prepareSourceItems($data['items'] ?? [], $lockedInvoice->id, $customerId);

                if (blank($data['delivery_note_no'] ?? null)) {
                    $deliveryNoteNo = collect($items)->pluck('source_delivery_note_no')->filter()->first();
                    if ($deliveryNoteNo) {
                        $data['delivery_note_no'] = $deliveryNoteNo;
                    }
                }

                if ($customerId === null) {
                    $customerId = collect($items)->pluck('source_customer_id')->filter()->first();
                    if ($customerId) {
                        $data['customer_id'] = $customerId;
                    }
                }

                $totals = $this->calculate($items, (float) ($data['ppn_rate'] ?? self::DEFAULT_PPN_RATE));
            }

            $lockedInvoice->fill(array_merge(
                $this->headerAttributes($data),
                [
                    'invoice_no' => $invoiceNo,
                    'invoice_date' => $date->toDateString(),
                ],
                $this->paymentAttributes($data),
                $totals['amounts'],
            ));
            $lockedInvoice->save();

            $lockedInvoice->items()->delete();
            $this->syncItems($lockedInvoice, $totals['items']);

            if (($data['payment_status'] ?? null) === Invoice::PAYMENT_PAID) {
                $this->paymentService->quickPayInvoice($lockedInvoice, $data['paid_at'] ?? null);
            } else {
                $this->paymentService->refreshInvoiceStatus($lockedInvoice);
            }

            return $lockedInvoice->load('items');
        });
    }

    /**
     * Hapus invoice beserta seluruh baris barangnya.
     * Alokasi pembayaran dilepas agar pembayaran tetap tersimpan sebagai kredit customer.
     */
    public function delete(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice): void {
            $invoice->paymentAllocations()->delete();
            $invoice->items()->delete();
            $invoice->delete();
        });
    }

    /**
     * Hitung subtotal, DPP, PPN, total, dan nilai tiap baris barang.
     *
     * @param  array<int|string, mixed>  $items
     * @return array{items: array<int, array<string, mixed>>, amounts: array<string, float>}
     */
    public function calculate(array $items, float $ppnRate): array
    {
        $normalizedItems = [];
        $subtotal = 0.0;

        foreach (array_values($items) as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $quantity = round((float) ($item['quantity'] ?? 0), 3);
            $unitPrice = round((float) ($item['unit_price'] ?? 0), 6);
            $lineTotal = round($quantity * $unitPrice, 2);
            $subtotal += $lineTotal;

            $stockMovementId = isset($item['stock_movement_id']) && $item['stock_movement_id'] !== ''
                ? (int) $item['stock_movement_id']
                : null;
            $baseQuantity = $stockMovementId !== null && isset($item['base_quantity']) && is_numeric($item['base_quantity'])
                ? round((float) $item['base_quantity'], 3)
                : null;
            $conversionFactor = $stockMovementId !== null && isset($item['conversion_factor']) && is_numeric($item['conversion_factor'])
                ? round((float) $item['conversion_factor'], 3)
                : null;

            $normalizedItems[] = [
                'stock_movement_id' => $stockMovementId,
                'description' => trim((string) ($item['description'] ?? '')),
                'quantity' => $quantity,
                'base_quantity' => $baseQuantity,
                'base_unit' => $stockMovementId !== null ? $this->nullableTrim($item['base_unit'] ?? null) : null,
                'unit' => trim((string) ($item['unit'] ?? '')),
                'conversion_unit' => $stockMovementId !== null ? $this->nullableTrim($item['conversion_unit'] ?? null) : null,
                'conversion_factor' => $conversionFactor,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'sort_order' => $index,
            ];
        }

        $subtotal = round($subtotal, 2);

        // DPP PPN = 11/12 x subtotal; PPN = tarif PPN x DPP; total = subtotal + PPN.
        $dpp = round($subtotal * 11 / 12, 2);
        $ppn = round($dpp * $ppnRate / 100, 2);

        return [
            'items' => $normalizedItems,
            'amounts' => [
                'ppn_rate' => round($ppnRate, 2),
                'subtotal' => $subtotal,
                'dpp_amount' => $dpp,
                'ppn_amount' => $ppn,
                'total_amount' => round($subtotal + $ppn, 2),
            ],
        ];
    }

    private function ensurePiInvoiceAllowed(ProformaInvoice $pi, string $type): void
    {
        if ($pi->isPelunasanDocument()) {
            $parentNo = $pi->parentPi()->value('pi_no');

            throw ValidationException::withMessages([
                'invoice_type' => 'PI Pelunasan adalah dokumen terpisah dan tidak dapat ditagihkan langsung. Buat Invoice dari PI induk'.($parentNo ? ' '.$parentNo : '').'.',
            ]);
        }

        if ($type === Invoice::TYPE_FULL) {
            if ($pi->invoices()->exists() || $pi->taxInvoices()->exists()) {
                throw ValidationException::withMessages([
                    'invoice_type' => 'PI ini sudah memiliki dokumen. Gunakan Invoice DP/Pelunasan atau hapus dokumen terkait terlebih dahulu.',
                ]);
            }

            return;
        }

        if ($pi->invoices()->where('invoice_type', $type)->exists()) {
            throw ValidationException::withMessages([
                'invoice_type' => $type === Invoice::TYPE_DP
                    ? 'Invoice DP untuk PI ini sudah dibuat.'
                    : 'Invoice Pelunasan untuk PI ini sudah dibuat.',
            ]);
        }

        if ($type === Invoice::TYPE_DP) {
            if ((float) $pi->dp_percent <= 0) {
                throw ValidationException::withMessages([
                    'invoice_type' => 'PI ini tidak memiliki DP. Buat Invoice Penuh dari PI.',
                ]);
            }

            if ($pi->invoices()->where('invoice_type', Invoice::TYPE_FULL)->exists()
                || $pi->invoices()->where('invoice_type', Invoice::TYPE_SETTLEMENT)->exists()) {
                throw ValidationException::withMessages([
                    'invoice_type' => 'Invoice DP tidak dapat dibuat setelah Invoice Penuh/Pelunasan ada.',
                ]);
            }
        }

        if ($type === Invoice::TYPE_SETTLEMENT
            && $pi->invoices()->where('invoice_type', Invoice::TYPE_FULL)->exists()) {
            throw ValidationException::withMessages([
                'invoice_type' => 'PI ini sudah ditagih penuh, jadi Invoice Pelunasan tidak diperlukan.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyPiHeader(array $data, ProformaInvoice $pi): array
    {
        $data['customer_id'] = $pi->customer_id;
        $data['customer_name'] = $pi->customer_name;
        $data['customer_npwp'] = $pi->customer_npwp;
        $data['customer_address'] = $pi->customer_address;
        $data['po_no'] = $pi->po_no;
        $data['pi_no'] = $pi->pi_no;
        $data['purchase_order_id'] = $pi->purchase_order_id;
        $data['ppn_rate'] = $pi->ppn_rate;

        if (blank($data['signer_name'] ?? null)) {
            $data['signer_name'] = $pi->signer_name;
        }

        if (blank($data['bank_code'] ?? null)) {
            $data['bank_code'] = $pi->bank_code;
        }

        return $data;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function preparePiInvoiceItems(ProformaInvoice $pi): array
    {
        $items = $pi->relationLoaded('items') ? $pi->items : $pi->items()->get();

        return $items->values()->map(fn ($item, int $index) => [
            'description' => $item->description,
            'quantity' => $item->quantity,
            'unit' => $item->unit,
            'unit_price' => $item->unit_price,
            'stock_movement_id' => null,
            'base_quantity' => null,
            'base_unit' => null,
            'conversion_unit' => null,
            'conversion_factor' => null,
            'sort_order' => $index,
        ])->all();
    }

    /**
     * @param  array{subtotal: float, dpp_amount: float, ppn_amount: float, total_amount: float, percent: float}  $allocation
     * @return array<string, mixed>
     */
    private function derivedPiItem(ProformaInvoice $pi, string $type, array $allocation): array
    {
        return [
            'stock_movement_id' => null,
            'description' => $pi->invoiceSummaryDescription($type),
            'quantity' => 1.0,
            'base_quantity' => null,
            'base_unit' => null,
            'unit' => 'paket',
            'conversion_unit' => null,
            'conversion_factor' => null,
            'unit_price' => $allocation['subtotal'],
            'line_total' => $allocation['subtotal'],
            'sort_order' => 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function paymentAttributes(array $data): array
    {
        if (! array_key_exists('payment_status', $data)) {
            return [];
        }

        $isPaid = ($data['payment_status'] ?? Invoice::PAYMENT_UNPAID) === Invoice::PAYMENT_PAID;
        $paidAt = $isPaid
            ? ($this->nullableTrim($data['paid_at'] ?? null) ?: now()->toDateString())
            : null;

        return [
            'payment_status' => $isPaid ? Invoice::PAYMENT_PAID : Invoice::PAYMENT_UNPAID,
            'paid_at' => $paidAt,
        ];
    }

    /**
     * Validasi tautan referensi surat jalan dan lengkapi snapshot barang.
     *
     * @param  array<int|string, mixed>  $items
     * @return array<int, array<string, mixed>>
     */
    private function prepareSourceItems(array $items, ?int $ignoreInvoiceId, ?int $customerId): array
    {
        $prepared = [];
        $normalized = [];

        foreach (array_values($items) as $item) {
            if (is_array($item)) {
                $normalized[] = $item;
            }
        }

        $movementIds = [];
        foreach ($normalized as $item) {
            $rawId = $item['stock_movement_id'] ?? null;

            if ($rawId === null || $rawId === '') {
                continue;
            }

            $movementId = (int) $rawId;

            if (in_array($movementId, $movementIds, true)) {
                throw ValidationException::withMessages([
                    'items' => 'Referensi surat jalan yang sama dipilih lebih dari sekali.',
                ]);
            }

            $movementIds[] = $movementId;
        }

        $movements = [];
        if ($movementIds !== []) {
            $movements = StockMovement::query()
                ->whereIn('id', $movementIds)
                ->with([
                    'item' => fn ($query) => $query->withTrashed(),
                    'customer' => fn ($query) => $query->withTrashed(),
                ])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
        }

        foreach ($normalized as $item) {
            $rawId = $item['stock_movement_id'] ?? null;
            $movementId = ($rawId === null || $rawId === '') ? null : (int) $rawId;

            $item['stock_movement_id'] = $movementId;
            $item['source_delivery_note_no'] = null;
            $item['source_customer_id'] = null;

            if ($movementId !== null) {
                $movement = $movements->get($movementId);

                if (! $movement) {
                    throw ValidationException::withMessages([
                        'items' => 'Referensi surat jalan yang dipilih tidak ditemukan.',
                    ]);
                }

                $reference = $movement->reference_no ?: 'tanpa nomor';

                if ($movement->type !== StockMovement::TYPE_OUT || $movement->isCancelled()) {
                    throw ValidationException::withMessages([
                        'items' => "Referensi {$reference} bukan pengiriman aktif dan tidak dapat ditagih.",
                    ]);
                }

                if ($customerId !== null && $movement->customer_id !== null && (int) $movement->customer_id !== $customerId) {
                    throw ValidationException::withMessages([
                        'items' => "Customer invoice tidak sesuai dengan customer pada referensi {$reference}.",
                    ]);
                }

                $existing = InvoiceItem::query()
                    ->where('stock_movement_id', $movement->id)
                    ->when($ignoreInvoiceId !== null, fn ($query) => $query->where('invoice_id', '!=', $ignoreInvoiceId))
                    ->with('invoice:id,invoice_no')
                    ->first();

                if ($existing) {
                    $existingNo = $existing->invoice?->invoice_no ?? 'lain';
                    throw ValidationException::withMessages([
                        'items' => "Referensi {$reference} sudah dipakai pada invoice {$existingNo}.",
                    ]);
                }

                $item['base_quantity'] = $movement->quantity;
                $item['base_unit'] = $movement->item?->unit ?? ($item['base_unit'] ?? null);

                if (blank($item['conversion_unit'] ?? null) && filled($movement->item?->secondary_unit)) {
                    $item['conversion_unit'] = $movement->item->secondary_unit;
                }

                if (blank($item['conversion_factor'] ?? null) && filled($movement->item?->conversion_factor)) {
                    $item['conversion_factor'] = $movement->item->conversion_factor;
                }

                $this->ensureReferenceQuantityMatches($reference, $item);

                $item['source_delivery_note_no'] = $movement->reference_no;
                $item['source_customer_id'] = $movement->customer_id;
            } else {
                $item['base_quantity'] = null;
                $item['base_unit'] = null;
                $item['conversion_unit'] = null;
                $item['conversion_factor'] = null;
            }

            $prepared[] = $item;
        }

        return $prepared;
    }

    /**
     * Pastikan qty dan satuan jual pada baris tetap sesuai hasil pengiriman,
     * baik dalam satuan stok maupun satuan konversi.
     *
     * @param  array<string, mixed>  $item
     */
    private function ensureReferenceQuantityMatches(string $reference, array $item): void
    {
        $baseUnit = $this->normalizeUnit($item['base_unit'] ?? null);
        $unit = $this->normalizeUnit($item['unit'] ?? null);
        $baseQuantity = round((float) ($item['base_quantity'] ?? 0), 3);
        $quantity = round((float) ($item['quantity'] ?? 0), 3);

        if ($baseUnit === '' || $unit === '') {
            return;
        }

        $conversionUnit = $this->normalizeUnit($item['conversion_unit'] ?? null);
        $conversionFactor = round((float) ($item['conversion_factor'] ?? 0), 3);

        if ($unit === $baseUnit) {
            $expected = $baseQuantity;
        } elseif ($conversionUnit !== '' && $conversionFactor > 0 && $unit === $conversionUnit) {
            $expected = round($baseQuantity * $conversionFactor, 3);
        } else {
            throw ValidationException::withMessages([
                'items' => "Satuan barang untuk referensi {$reference} tidak sesuai. Gunakan {$item['base_unit']}"
                    .(filled($item['conversion_unit'] ?? null) ? " atau {$item['conversion_unit']}" : '').'.',
            ]);
        }

        if (abs($quantity - $expected) > 0.0005) {
            $formattedExpected = rtrim(rtrim(number_format($expected, 3, ',', '.'), '0'), ',');

            throw ValidationException::withMessages([
                'items' => "Jumlah barang untuk referensi {$reference} harus {$formattedExpected} {$item['unit']}.",
            ]);
        }
    }

    private function normalizeUnit(mixed $unit): string
    {
        return mb_strtolower(str_replace(['²', ' '], ['2', ''], trim((string) $unit)));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function headerAttributes(array $data): array
    {
        $signer = trim((string) ($data['signer_name'] ?? ''));
        $purchaseOrderId = filled($data['purchase_order_id'] ?? null) ? (int) $data['purchase_order_id'] : null;
        $poNo = $this->nullableTrim($data['po_no'] ?? null);

        if ($poNo === null && $purchaseOrderId !== null) {
            $poNo = PurchaseOrder::query()->whereKey($purchaseOrderId)->value('po_no');
        }

        return [
            'customer_id' => filled($data['customer_id'] ?? null) ? (int) $data['customer_id'] : null,
            'purchase_order_id' => $purchaseOrderId,
            'customer_name' => trim((string) ($data['customer_name'] ?? '')),
            'customer_npwp' => $this->nullableTrim($data['customer_npwp'] ?? null),
            'customer_address' => $this->nullableTrim($data['customer_address'] ?? null),
            'po_no' => $poNo,
            'pi_no' => $this->nullableTrim($data['pi_no'] ?? null),
            'delivery_note_no' => $this->nullableTrim($data['delivery_note_no'] ?? null),
            'signer_name' => $signer !== '' ? $signer : self::DEFAULT_SIGNER,
            'bank_code' => $this->resolveBankCode($data['bank_code'] ?? null),
        ];
    }

    private function resolveBankCode(mixed $bankCode): string
    {
        $bankCode = mb_strtolower(trim((string) $bankCode));

        return array_key_exists($bankCode, Invoice::BANKS) ? $bankCode : Invoice::DEFAULT_BANK;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncItems(Invoice $invoice, array $items): void
    {
        foreach ($items as $item) {
            $invoice->items()->create($item);
        }
    }

    private function nextNumber(Carbon $date): string
    {
        $numbers = Invoice::query()
            ->where('invoice_no', 'like', $this->numberLikePattern($date))
            ->lockForUpdate()
            ->pluck('invoice_no')
            ->all();

        return $this->formatNumber($this->highestSequence($numbers, $date) + 1, $date);
    }

    /**
     * @param  array<int, string|null>  $numbers
     */
    private function highestSequence(array $numbers, Carbon $date): int
    {
        $roman = self::ROMAN_MONTHS[(int) $date->month] ?? (string) $date->month;
        $pattern = '/^(\d+)\/INV\/'.self::NUMBER_CODE.'\/'.preg_quote($roman, '/').'\/'.$date->year.'$/';
        $highest = 0;

        foreach ($numbers as $number) {
            if (preg_match($pattern, (string) $number, $matches) === 1) {
                $highest = max($highest, (int) $matches[1]);
            }
        }

        return $highest;
    }

    private function formatNumber(int $sequence, Carbon $date): string
    {
        $roman = self::ROMAN_MONTHS[(int) $date->month] ?? (string) $date->month;

        return sprintf('%03d/INV/%s/%s/%d', $sequence, self::NUMBER_CODE, $roman, $date->year);
    }

    private function numberLikePattern(Carbon $date): string
    {
        $roman = self::ROMAN_MONTHS[(int) $date->month] ?? (string) $date->month;

        return '%/INV/'.self::NUMBER_CODE.'/'.$roman.'/'.$date->year;
    }

    private function resolveDate(\DateTimeInterface|string|null $date): Carbon
    {
        if ($date instanceof \DateTimeInterface) {
            return Carbon::instance($date);
        }

        if (is_string($date) && trim($date) !== '') {
            return Carbon::parse($date);
        }

        return now();
    }

    private function nullableTrim(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text === '' ? null : $text;
    }
}
