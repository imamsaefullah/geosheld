<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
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

    public function __construct(private readonly InvoiceService $invoiceService) {}

    public function previewNextNumber(\DateTimeInterface|string|null $date = null): string
    {
        $date = $this->resolveDate($date);
        $numbers = PurchaseOrder::query()
            ->where('po_no', 'like', $this->numberLikePattern($date))
            ->pluck('po_no')
            ->all();

        return $this->formatNumber($this->highestSequence($numbers, $date) + 1, $date);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($data): PurchaseOrder {
            $date = $this->resolveDate($data['po_date'] ?? null);
            $poNo = trim((string) ($data['po_no'] ?? ''));

            if ($poNo === '') {
                $poNo = $this->nextNumber($date);
            }

            $items = $this->prepareItems($data['items'] ?? []);
            $totals = $this->invoiceService->calculate($items, (float) ($data['ppn_rate'] ?? self::DEFAULT_PPN_RATE));

            $purchaseOrder = PurchaseOrder::query()->create(array_merge(
                $this->headerAttributes($data),
                [
                    'po_no' => $poNo,
                    'po_date' => $date->toDateString(),
                ],
                $totals['amounts'],
            ));

            $this->syncItems($purchaseOrder, $totals['items']);

            return $purchaseOrder->load('items');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PurchaseOrder $purchaseOrder, array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder, $data): PurchaseOrder {
            $locked = PurchaseOrder::query()
                ->whereKey($purchaseOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->hasLinkedDocuments()) {
                throw ValidationException::withMessages([
                    'po_no' => 'PO masuk yang sudah memiliki PI atau Invoice tidak dapat diubah.',
                ]);
            }

            $date = $this->resolveDate($data['po_date'] ?? null);
            $poNo = trim((string) ($data['po_no'] ?? ''));

            if ($poNo === '') {
                $poNo = $locked->po_no;
            }

            $items = $this->prepareItems($data['items'] ?? []);
            $totals = $this->invoiceService->calculate($items, (float) ($data['ppn_rate'] ?? self::DEFAULT_PPN_RATE));

            $locked->fill(array_merge(
                $this->headerAttributes($data),
                [
                    'po_no' => $poNo,
                    'po_date' => $date->toDateString(),
                ],
                $totals['amounts'],
            ));
            $locked->save();

            $locked->items()->delete();
            $this->syncItems($locked, $totals['items']);

            return $locked->load('items');
        });
    }

    public function delete(PurchaseOrder $purchaseOrder): void
    {
        DB::transaction(function () use ($purchaseOrder): void {
            $locked = PurchaseOrder::query()
                ->whereKey($purchaseOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->hasLinkedDocuments()) {
                throw ValidationException::withMessages([
                    'po_no' => 'PO masuk yang sudah memiliki PI atau Invoice tidak dapat dihapus.',
                ]);
            }

            $locked->items()->delete();
            $locked->delete();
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
    private function syncItems(PurchaseOrder $purchaseOrder, array $items): void
    {
        foreach ($items as $item) {
            PurchaseOrderItem::query()->create(array_merge($item, [
                'purchase_order_id' => $purchaseOrder->id,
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

        return [
            'customer_id' => filled($data['customer_id'] ?? null) ? (int) $data['customer_id'] : null,
            'customer_name' => trim((string) ($data['customer_name'] ?? '')),
            'customer_npwp' => $this->nullableTrim($data['customer_npwp'] ?? null),
            'customer_address' => $this->nullableTrim($data['customer_address'] ?? null),
            'notes' => $this->nullableTrim($data['notes'] ?? null),
            'signer_name' => $signer !== '' ? $signer : self::DEFAULT_SIGNER,
        ];
    }

    private function nextNumber(Carbon $date): string
    {
        $numbers = PurchaseOrder::query()
            ->where('po_no', 'like', $this->numberLikePattern($date))
            ->lockForUpdate()
            ->pluck('po_no')
            ->all();

        return $this->formatNumber($this->highestSequence($numbers, $date) + 1, $date);
    }

    /**
     * @param  array<int, string|null>  $numbers
     */
    private function highestSequence(array $numbers, Carbon $date): int
    {
        $roman = self::ROMAN_MONTHS[(int) $date->month] ?? (string) $date->month;
        $pattern = '/^(\d+)\/PO\/'.self::NUMBER_CODE.'\/'.preg_quote($roman, '/').'\/'.$date->year.'$/';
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

        return sprintf('%03d/PO/%s/%s/%d', $sequence, self::NUMBER_CODE, $roman, $date->year);
    }

    private function numberLikePattern(Carbon $date): string
    {
        $roman = self::ROMAN_MONTHS[(int) $date->month] ?? (string) $date->month;

        return '%/PO/'.self::NUMBER_CODE.'/'.$roman.'/'.$date->year;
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
