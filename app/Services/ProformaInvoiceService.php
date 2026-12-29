<?php

namespace App\Services;

use App\Models\ProformaInvoice;
use App\Models\ProformaInvoiceItem;
use App\Models\PurchaseOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProformaInvoiceService
{
    public const NUMBER_CODE = 'SCPD';

    public const DEFAULT_SIGNER = 'CHEN DAXI';

    public const DEFAULT_PPN_RATE = 12.0;

    public const DEFAULT_DP_PERCENT = 30.0;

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

    public function __construct(private readonly InvoiceService $invoiceService) {}

    public function previewNextNumber(\DateTimeInterface|string|null $date = null): string
    {
        $date = $this->resolveDate($date);
        $numbers = ProformaInvoice::query()
            ->where('pi_no', 'like', $this->numberLikePattern($date))
            ->pluck('pi_no')
            ->all();

        return $this->formatNumber($this->highestSequence($numbers, $date) + 1, $date);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ProformaInvoice
    {
        return DB::transaction(function () use ($data): ProformaInvoice {
            $date = $this->resolveDate($data['pi_date'] ?? null);
            $piNo = trim((string) ($data['pi_no'] ?? ''));

            if ($piNo === '') {
                $piNo = $this->nextNumber($date);
            }

            $items = $this->prepareItems($data['items'] ?? []);
            $totals = $this->invoiceService->calculate($items, (float) ($data['ppn_rate'] ?? self::DEFAULT_PPN_RATE));
            $dpPercent = round(max(0, min(100, (float) ($data['dp_percent'] ?? 0))), 2);
            $dpAmount = round($totals['amounts']['total_amount'] * $dpPercent / 100, 2);
            $settlementAmount = round($totals['amounts']['total_amount'] - $dpAmount, 2);

            $proforma = ProformaInvoice::query()->create(array_merge(
                $this->headerAttributes($data),
                [
                    'pi_no' => $piNo,
                    'pi_date' => $date->toDateString(),
                    'dp_percent' => $dpPercent,
                    'dp_amount' => $dpAmount,
                    'settlement_amount' => $settlementAmount,
                ],
                $totals['amounts'],
            ));

            $this->syncItems($proforma, $totals['items']);

            return $proforma->load('items');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ProformaInvoice $proformaInvoice, array $data): ProformaInvoice
    {
        return DB::transaction(function () use ($proformaInvoice, $data): ProformaInvoice {
            $locked = ProformaInvoice::query()
                ->whereKey($proformaInvoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->hasAnyDocuments()) {
                throw ValidationException::withMessages([
                    'pi_no' => 'PI yang sudah memiliki Invoice, Faktur Pajak, atau PI Pelunasan tidak dapat diubah.',
                ]);
            }

            $date = $this->resolveDate($data['pi_date'] ?? null);
            $piNo = trim((string) ($data['pi_no'] ?? ''));

            if ($piNo === '') {
                $piNo = $locked->pi_no;
            }

            $items = $this->prepareItems($data['items'] ?? []);
            $totals = $this->invoiceService->calculate($items, (float) ($data['ppn_rate'] ?? self::DEFAULT_PPN_RATE));
            $dpPercent = round(max(0, min(100, (float) ($data['dp_percent'] ?? 0))), 2);
            $dpAmount = round($totals['amounts']['total_amount'] * $dpPercent / 100, 2);
            $settlementAmount = round($totals['amounts']['total_amount'] - $dpAmount, 2);

            $locked->fill(array_merge(
                $this->headerAttributes($data),
                [
                    'pi_no' => $piNo,
                    'pi_date' => $date->toDateString(),
                    'dp_percent' => $dpPercent,
                    'dp_amount' => $dpAmount,
                    'settlement_amount' => $settlementAmount,
                ],
                $totals['amounts'],
            ));
            $locked->save();

            $locked->items()->delete();
            $this->syncItems($locked, $totals['items']);

            return $locked->load('items');
        });
    }

    public function delete(ProformaInvoice $proformaInvoice): void
    {
        DB::transaction(function () use ($proformaInvoice): void {
            $locked = ProformaInvoice::query()
                ->whereKey($proformaInvoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->hasAnyDocuments()) {
                throw ValidationException::withMessages([
                    'pi_no' => 'PI yang sudah memiliki Invoice, Faktur Pajak, atau PI Pelunasan tidak dapat dihapus.',
                ]);
            }

            $locked->paymentAllocations()->delete();
            $locked->items()->delete();
            $locked->delete();
        });
    }

    /**
     * Buat dokumen PI Pelunasan terpisah dengan nomor PI berikutnya pada saat dicetak.
     */
    public function createPelunasan(ProformaInvoice $source): ProformaInvoice
    {
        return DB::transaction(function () use ($source): ProformaInvoice {
            $parent = ProformaInvoice::query()
                ->whereKey($source->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = ProformaInvoice::query()
                ->where('parent_pi_id', $parent->id)
                ->first();

            if ($existing) {
                return $existing->load('items');
            }

            if ($parent->isPelunasanDocument() || ! $parent->isSplitBilling()) {
                throw ValidationException::withMessages([
                    'pi_no' => 'PI ini tidak memiliki sisa pelunasan yang dapat dibuatkan PI Pelunasan.',
                ]);
            }

            $date = $this->resolveDate(null);
            $piNo = $this->nextNumber($date);
            $items = $parent->items()->get();

            $pelunasan = ProformaInvoice::query()->create([
                'parent_pi_id' => $parent->id,
                'document_type' => ProformaInvoice::DOCUMENT_PELUNASAN,
                'pi_no' => $piNo,
                'pi_date' => $date->toDateString(),
                'customer_id' => $parent->customer_id,
                'purchase_order_id' => $parent->purchase_order_id,
                'customer_name' => $parent->customer_name,
                'customer_npwp' => $parent->customer_npwp,
                'customer_address' => $parent->customer_address,
                'po_no' => $parent->po_no,
                'ppn_rate' => $parent->ppn_rate,
                'subtotal' => $parent->subtotal,
                'dpp_amount' => $parent->dpp_amount,
                'ppn_amount' => $parent->ppn_amount,
                'total_amount' => $parent->total_amount,
                'dp_percent' => $parent->dp_percent,
                'dp_amount' => $parent->dp_amount,
                'settlement_amount' => $parent->settlement_amount,
                'tax_invoice_mode' => $parent->tax_invoice_mode,
                'signer_name' => $parent->signer_name,
                'bank_code' => $parent->bank_code,
                'notes' => $parent->notes,
            ]);

            foreach ($items as $item) {
                ProformaInvoiceItem::query()->create([
                    'proforma_invoice_id' => $pelunasan->id,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                    'unit_price' => $item->unit_price,
                    'line_total' => $item->line_total,
                    'sort_order' => $item->sort_order,
                ]);
            }

            return $pelunasan->load('items');
        });
    }

    /**
     * @param  array<int|string, mixed>  $items
     * @return array<int, array<string, mixed>>
     */
    private function prepareItems(array $items): array
    {
        $prepared = [];

        foreach (array_values($items) as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $prepared[] = [
                'description' => trim((string) ($item['description'] ?? '')),
                'quantity' => round((float) ($item['quantity'] ?? 0), 3),
                'unit' => trim((string) ($item['unit'] ?? '')),
                'unit_price' => round((float) ($item['unit_price'] ?? 0), 6),
                'sort_order' => $index,
            ];
        }

        return $prepared;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncItems(ProformaInvoice $proformaInvoice, array $items): void
    {
        foreach ($items as $item) {
            ProformaInvoiceItem::query()->create(array_merge($item, [
                'proforma_invoice_id' => $proformaInvoice->id,
                'line_total' => round((float) $item['quantity'] * (float) $item['unit_price'], 2),
            ]));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function headerAttributes(array $data): array
    {
        $signer = trim((string) ($data['signer_name'] ?? ''));
        $bankCode = mb_strtolower(trim((string) ($data['bank_code'] ?? '')));
        $taxMode = (string) ($data['tax_invoice_mode'] ?? ProformaInvoice::TAX_MODE_SPLIT);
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
            'tax_invoice_mode' => $taxMode === ProformaInvoice::TAX_MODE_FULL
                ? ProformaInvoice::TAX_MODE_FULL
                : ProformaInvoice::TAX_MODE_SPLIT,
            'notes' => $this->nullableTrim($data['notes'] ?? null),
            'signer_name' => $signer !== '' ? $signer : self::DEFAULT_SIGNER,
            'bank_code' => array_key_exists($bankCode, ProformaInvoice::BANKS) ? $bankCode : ProformaInvoice::DEFAULT_BANK,
        ];
    }

    private function nextNumber(Carbon $date): string
    {
        $numbers = ProformaInvoice::query()
            ->where('pi_no', 'like', $this->numberLikePattern($date))
            ->lockForUpdate()
            ->pluck('pi_no')
            ->all();

        return $this->formatNumber($this->highestSequence($numbers, $date) + 1, $date);
    }

    /**
     * @param  array<int, string|null>  $numbers
     */
    private function highestSequence(array $numbers, Carbon $date): int
    {
        $roman = self::ROMAN_MONTHS[(int) $date->month] ?? (string) $date->month;
        $pattern = '/^(\d+)\/PI\/'.self::NUMBER_CODE.'\/'.preg_quote($roman, '/').'\/'.$date->year.'$/';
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

        return sprintf('%03d/PI/%s/%s/%d', $sequence, self::NUMBER_CODE, $roman, $date->year);
    }

    private function numberLikePattern(Carbon $date): string
    {
        $roman = self::ROMAN_MONTHS[(int) $date->month] ?? (string) $date->month;

        return '%/PI/'.self::NUMBER_CODE.'/'.$roman.'/'.$date->year;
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
