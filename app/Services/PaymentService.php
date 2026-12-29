<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\ProformaInvoice;
use App\Support\NumberInput;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public const NUMBER_CODE = 'SCPD';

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

    public function previewNextNumber(\DateTimeInterface|string|null $date = null): string
    {
        $date = $this->resolveDate($date);
        $numbers = Payment::query()
            ->where('payment_no', 'like', $this->numberLikePattern($date))
            ->pluck('payment_no')
            ->all();

        return $this->formatNumber($this->highestSequence($numbers, $date) + 1, $date);
    }

    /**
     * Catat pembayaran baru beserta alokasinya (opsional).
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Payment
    {
        return DB::transaction(function () use ($data): Payment {
            $date = $this->resolveDate($data['payment_date'] ?? null);
            $paymentNo = trim((string) ($data['payment_no'] ?? ''));

            if ($paymentNo === '') {
                $paymentNo = $this->nextNumber($date);
            }

            $payment = Payment::query()->create([
                'payment_no' => $paymentNo,
                'payment_date' => $date->toDateString(),
                'customer_id' => filled($data['customer_id'] ?? null) ? (int) $data['customer_id'] : null,
                'customer_name' => trim((string) ($data['customer_name'] ?? '')),
                'bank_code' => filled($data['bank_code'] ?? null) ? (string) $data['bank_code'] : null,
                'method' => (string) ($data['method'] ?? Payment::METHOD_TRANSFER),
                'reference_no' => $this->nullableTrim($data['reference_no'] ?? null),
                'amount' => round((float) NumberInput::normalize($data['amount'] ?? 0), 2),
                'note' => $this->nullableTrim($data['note'] ?? null),
                'created_by' => auth()->id(),
            ]);

            $this->syncAllocations($payment, $data['allocations'] ?? []);

            return $payment->load(['allocations.invoice', 'allocations.proformaInvoice']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Payment $payment, array $data): Payment
    {
        return DB::transaction(function () use ($payment, $data): Payment {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $date = $this->resolveDate($data['payment_date'] ?? null);
            $paymentNo = trim((string) ($data['payment_no'] ?? ''));

            if ($paymentNo === '') {
                $paymentNo = $locked->payment_no;
            }

            $locked->fill([
                'payment_no' => $paymentNo,
                'payment_date' => $date->toDateString(),
                'customer_id' => filled($data['customer_id'] ?? null) ? (int) $data['customer_id'] : null,
                'customer_name' => trim((string) ($data['customer_name'] ?? '')),
                'bank_code' => filled($data['bank_code'] ?? null) ? (string) $data['bank_code'] : null,
                'method' => (string) ($data['method'] ?? Payment::METHOD_TRANSFER),
                'reference_no' => $this->nullableTrim($data['reference_no'] ?? null),
                'amount' => round((float) NumberInput::normalize($data['amount'] ?? 0), 2),
                'note' => $this->nullableTrim($data['note'] ?? null),
            ]);
            $locked->save();

            if (array_key_exists('allocations', $data)) {
                $this->syncAllocations($locked, $data['allocations']);
            }

            return $locked->load(['allocations.invoice', 'allocations.proformaInvoice']);
        });
    }

    public function delete(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $invoiceIds = $locked->allocations()->whereNotNull('invoice_id')->pluck('invoice_id')->all();

            $locked->allocations()->delete();
            $locked->delete();

            $this->refreshInvoicesByIds($invoiceIds);
        });
    }

    /**
     * Tambahkan alokasi pembayaran ke satu invoice atau PI.
     */
    public function addAllocation(Payment $payment, string $target, mixed $amount): PaymentAllocation
    {
        return DB::transaction(function () use ($payment, $target, $amount): PaymentAllocation {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $parsed = $this->resolveAllocationTarget($this->parseTarget($target));
            $normalizedAmount = NumberInput::normalize($amount);
            $allocationAmount = round((float) $normalizedAmount, 2);

            if ($allocationAmount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal alokasi harus lebih dari 0.',
                ]);
            }

            $paymentRemaining = round((float) $locked->amount - (float) PaymentAllocation::query()->where('payment_id', $locked->id)->sum('amount'), 2);

            if ($allocationAmount > $paymentRemaining + 0.005) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal alokasi melebihi sisa pembayaran yang belum dialokasikan (Rp '.NumberInput::rupiah($paymentRemaining).').',
                ]);
            }

            $model = $this->findTarget($parsed['type'], $parsed['id']);
            $remainingDue = $this->remainingDueFor($parsed['type'], $parsed['id']);

            if ($allocationAmount > $remainingDue + 0.005) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal alokasi melebihi sisa tagihan '.$this->targetDisplayLabel($parsed['type'], $model).' (Rp '.NumberInput::rupiah($remainingDue).').',
                ]);
            }

            $allocation = PaymentAllocation::query()->create([
                'payment_id' => $locked->id,
                'invoice_id' => $parsed['type'] === 'invoice' ? $parsed['id'] : null,
                'proforma_invoice_id' => $parsed['type'] === 'pi' ? $parsed['id'] : null,
                'amount' => $allocationAmount,
            ]);

            if ($parsed['type'] === 'invoice') {
                $this->refreshInvoiceStatus($model);
            }

            return $allocation->load(['invoice', 'proformaInvoice']);
        });
    }

    public function deleteAllocation(PaymentAllocation $allocation): void
    {
        DB::transaction(function () use ($allocation): void {
            $locked = PaymentAllocation::query()->whereKey($allocation->id)->lockForUpdate()->firstOrFail();
            $invoiceId = $locked->invoice_id;
            $locked->delete();

            if ($invoiceId !== null) {
                $this->refreshInvoicesByIds([$invoiceId]);
            }
        });
    }

    /**
     * Catat pembayaran otomatis saat invoice ditandai Lunas lewat form invoice.
     */
    public function quickPayInvoice(Invoice $invoice, ?string $paidAt = null): void
    {
        $invoice->refresh();
        $remaining = $invoice->remainingAmount();

        if ($remaining <= 0.004) {
            $this->refreshInvoiceStatus($invoice);

            return;
        }

        $date = $this->resolveDate($paidAt ?: $invoice->invoice_date);
        $paymentNo = $this->nextNumber($date);

        $payment = Payment::query()->create([
            'payment_no' => $paymentNo,
            'payment_date' => $date->toDateString(),
            'customer_id' => $invoice->customer_id,
            'customer_name' => $invoice->customer_name,
            'bank_code' => $invoice->bank_code,
            'method' => Payment::METHOD_TRANSFER,
            'reference_no' => $invoice->invoice_no,
            'amount' => $remaining,
            'note' => 'Pembayaran dicatat dari status Lunas invoice '.$invoice->invoice_no,
            'created_by' => auth()->id(),
        ]);

        PaymentAllocation::query()->create([
            'payment_id' => $payment->id,
            'invoice_id' => $invoice->id,
            'amount' => $remaining,
        ]);

        $this->refreshInvoiceStatus($invoice);
    }

    /**
     * Pindahkan pembayaran langsung ke PI menjadi alokasi invoice baru dari PI tersebut.
     */
    public function allocatePiCreditToInvoice(ProformaInvoice $pi, Invoice $invoice): void
    {
        $invoice->loadMissing('paymentAllocations');
        $needed = $invoice->remainingAmount();

        if ($needed <= 0.004) {
            return;
        }

        $child = $pi->pelunasanDocument()->first();

        $parentAllocations = PaymentAllocation::query()
            ->where('proforma_invoice_id', $pi->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $childAllocations = $child
            ? PaymentAllocation::query()
                ->where('proforma_invoice_id', $child->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
            : collect();

        if ($invoice->invoice_type === Invoice::TYPE_DP) {
            // Invoice DP hanya menarik pembayaran yang dialokasikan ke PI induk (bagian DP).
            $this->moveAllocationsToInvoice($parentAllocations, $invoice, $needed);
        } elseif ($invoice->invoice_type === Invoice::TYPE_SETTLEMENT) {
            // Utamakan pembayaran PI Pelunasan; sisa pembayaran PI induk di atas nilai DP ikut dipindahkan.
            $this->moveAllocationsToInvoice($childAllocations, $invoice, $needed);

            if ($needed > 0.004) {
                $dpInvoice = $pi->invoices()->where('invoice_type', Invoice::TYPE_DP)->first();
                $dpAlreadyCovered = $dpInvoice
                    ? (float) PaymentAllocation::query()->where('invoice_id', $dpInvoice->id)->sum('amount')
                    : 0.0;
                $protectedDp = round(min(
                    max(0, (float) $pi->dp_amount - $dpAlreadyCovered),
                    (float) $parentAllocations->sum('amount'),
                ), 2);
                $this->moveAllocationsToInvoice($parentAllocations, $invoice, $needed, $protectedDp);
            }
        } else {
            $this->moveAllocationsToInvoice($parentAllocations, $invoice, $needed);

            if ($needed > 0.004) {
                $this->moveAllocationsToInvoice($childAllocations, $invoice, $needed);
            }
        }

        $this->refreshInvoiceStatus($invoice);
    }

    /**
     * @param  Collection<int, PaymentAllocation>  $allocations
     */
    private function moveAllocationsToInvoice($allocations, Invoice $invoice, float &$needed, float $protected = 0.0): void
    {
        $protectedRemaining = round(max(0, $protected), 2);

        foreach ($allocations as $allocation) {
            if ($needed <= 0.004) {
                break;
            }

            $allocated = (float) $allocation->amount;

            if ($allocated <= 0.004) {
                continue;
            }

            $keep = $protectedRemaining > 0 ? round(min($protectedRemaining, $allocated), 2) : 0.0;
            $protectedRemaining = round(max(0, $protectedRemaining - $keep), 2);
            $movable = round($allocated - $keep, 2);

            if ($movable <= 0.004) {
                continue;
            }

            $take = round(min($movable, $needed), 2);

            if ($take <= 0.004) {
                continue;
            }

            if (abs($allocated - $take) <= 0.005) {
                $allocation->forceFill([
                    'proforma_invoice_id' => null,
                    'invoice_id' => $invoice->id,
                ])->save();
            } else {
                $allocation->forceFill(['amount' => round($allocated - $take, 2)])->save();

                PaymentAllocation::query()->create([
                    'payment_id' => $allocation->payment_id,
                    'invoice_id' => $invoice->id,
                    'amount' => $take,
                ]);
            }

            $needed = round($needed - $take, 2);
        }
    }

    public function refreshInvoiceStatus(Invoice $invoice): void
    {
        $invoice->refresh();
        $paid = round((float) PaymentAllocation::query()->where('invoice_id', $invoice->id)->sum('amount'), 2);
        $total = round((float) $invoice->total_amount, 2);

        if ($paid <= 0.004) {
            $status = Invoice::PAYMENT_UNPAID;
        } elseif ($paid + 0.004 >= $total) {
            $status = Invoice::PAYMENT_PAID;
        } else {
            $status = Invoice::PAYMENT_PARTIAL;
        }

        $paidAt = null;

        if ($status === Invoice::PAYMENT_PAID) {
            $paidAt = Payment::query()
                ->whereHas('allocations', fn ($query) => $query->where('invoice_id', $invoice->id))
                ->max('payment_date');
        }

        $invoice->forceFill([
            'payment_status' => $status,
            'paid_at' => $paidAt,
        ])->saveQuietly();
    }

    /**
     * Daftar invoice dan PI yang masih memiliki sisa tagihan.
     * Bila $payment diberikan, alokasi milik pembayaran tersebut tidak dihitung
     * sehingga sisa yang tersedia adalah batas maksimal untuk pembayaran ini.
     *
     * @return array{invoices: list<array{key: string, label: string, remaining: float, customer_name: string}>, proforma_invoices: list<array{key: string, label: string, remaining: float, customer_name: string}>}
     */
    public function allocationTargets(?Payment $payment = null): array
    {
        $ignoreId = $payment?->id;

        $invoices = Invoice::query()
            ->with(['paymentAllocations', 'customer:id,name'])
            ->orderByDesc('invoice_date')
            ->orderBy('invoice_no')
            ->get()
            ->map(function (Invoice $invoice) use ($ignoreId): array {
                $used = (float) $invoice->paymentAllocations
                    ->when($ignoreId !== null, fn ($collection) => $collection->where('payment_id', '!=', $ignoreId))
                    ->sum('amount');
                $remaining = round(max(0, (float) $invoice->total_amount - $used), 2);

                return [
                    'key' => 'invoice:'.$invoice->id,
                    'label' => 'Invoice '.$invoice->invoice_no.' — '.$invoice->customer_name.' — Sisa Rp '.NumberInput::rupiah($remaining),
                    'remaining' => $remaining,
                    'customer_name' => $invoice->customer_name,
                ];
            })
            ->filter(fn (array $row) => $row['remaining'] > 0.004)
            ->values()
            ->all();

        $proformaInvoices = ProformaInvoice::query()
            ->with([
                'paymentAllocations',
                'invoices.paymentAllocations',
                'pelunasanDocument.paymentAllocations',
                'pelunasanDocument.invoices.paymentAllocations',
                'parentPi.paymentAllocations',
                'parentPi.invoices.paymentAllocations',
            ])
            ->orderByDesc('pi_date')
            ->orderBy('pi_no')
            ->get()
            ->filter(fn (ProformaInvoice $pi) => $pi->paymentInvoice() === null)
            ->map(function (ProformaInvoice $pi) use ($ignoreId): array {
                $remaining = $pi->targetRemainingAmount($ignoreId);

                return [
                    'key' => 'pi:'.$pi->id,
                    'label' => 'PI '.$pi->pi_no.' — '.$pi->customer_name.' — Sisa Rp '.NumberInput::rupiah($remaining),
                    'remaining' => $remaining,
                    'customer_name' => $pi->customer_name,
                ];
            })
            ->filter(fn (array $row) => $row['remaining'] > 0.004)
            ->values()
            ->all();

        return [
            'invoices' => $invoices,
            'proforma_invoices' => $proformaInvoices,
        ];
    }

    /**
     * @param  array<int|string, mixed>  $rows
     */
    private function syncAllocations(Payment $payment, array $rows): void
    {
        $oldInvoiceIds = $payment->allocations()->whereNotNull('invoice_id')->pluck('invoice_id')->all();
        $payment->allocations()->delete();

        $paymentAmount = round((float) $payment->amount, 2);
        $allocatedTotal = 0.0;
        $usedPerTarget = [];
        $newInvoiceIds = [];

        foreach (array_values($rows) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $target = trim((string) ($row['target'] ?? ''));
            $rawAmount = $row['amount'] ?? '';

            if ($target === '' && ($rawAmount === '' || $rawAmount === null)) {
                continue;
            }

            if ($target === '') {
                throw ValidationException::withMessages([
                    'allocations' => 'Pilih invoice atau PI untuk setiap baris alokasi yang diisi.',
                ]);
            }

            if ($rawAmount === '' || $rawAmount === null) {
                throw ValidationException::withMessages([
                    'allocations' => 'Nominal alokasi wajib diisi untuk dokumen yang dipilih.',
                ]);
            }

            $parsed = $this->resolveAllocationTarget($this->parseTarget($target));
            $model = $this->findTarget($parsed['type'], $parsed['id']);
            $amount = round((float) NumberInput::normalize($rawAmount), 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'allocations' => 'Nominal alokasi harus lebih dari 0.',
                ]);
            }

            $allocatedTotal = round($allocatedTotal + $amount, 2);

            if ($allocatedTotal > $paymentAmount + 0.005) {
                throw ValidationException::withMessages([
                    'allocations' => 'Total alokasi melebihi jumlah pembayaran (Rp '.NumberInput::rupiah($paymentAmount).').',
                ]);
            }

            $remainingDue = $this->remainingDueFor($parsed['type'], $parsed['id'], $payment->id);
            $resolvedKey = $parsed['type'].':'.$parsed['id'];
            $alreadyUsed = $usedPerTarget[$resolvedKey] ?? 0.0;

            if ($amount > ($remainingDue - $alreadyUsed) + 0.005) {
                throw ValidationException::withMessages([
                    'allocations' => 'Alokasi untuk '.$this->targetDisplayLabel($parsed['type'], $model).' melebihi sisa tagihan (Rp '.NumberInput::rupiah(max(0, $remainingDue - $alreadyUsed)).').',
                ]);
            }

            $usedPerTarget[$resolvedKey] = round($alreadyUsed + $amount, 2);

            PaymentAllocation::query()->create([
                'payment_id' => $payment->id,
                'invoice_id' => $parsed['type'] === 'invoice' ? $parsed['id'] : null,
                'proforma_invoice_id' => $parsed['type'] === 'pi' ? $parsed['id'] : null,
                'amount' => $amount,
            ]);

            if ($parsed['type'] === 'invoice') {
                $newInvoiceIds[] = $parsed['id'];
            }
        }

        $this->refreshInvoicesByIds(array_values(array_unique(array_merge($oldInvoiceIds, $newInvoiceIds))));
    }

    /**
     * @return array{type: string, id: int}
     */
    private function parseTarget(string $target): array
    {
        if (preg_match('/^(invoice|pi):(\d+)$/', $target, $matches) !== 1) {
            throw ValidationException::withMessages([
                'allocations' => 'Dokumen alokasi tidak valid.',
            ]);
        }

        return [
            'type' => $matches[1],
            'id' => (int) $matches[2],
        ];
    }

    /**
     * Pembayaran untuk tahap PI yang sudah ditagihkan lewat Invoice diarahkan ke Invoice tersebut.
     *
     * @param  array{type: string, id: int}  $parsed
     * @return array{type: string, id: int}
     */
    private function resolveAllocationTarget(array $parsed): array
    {
        if ($parsed['type'] !== 'pi') {
            return $parsed;
        }

        $pi = ProformaInvoice::query()
            ->with(['invoices', 'parentPi.invoices'])
            ->find($parsed['id']);

        $invoice = $pi?->paymentInvoice();

        return $invoice
            ? ['type' => 'invoice', 'id' => $invoice->id]
            : $parsed;
    }

    private function findTarget(string $type, int $id): Invoice|ProformaInvoice
    {
        $model = $type === 'invoice'
            ? Invoice::query()->find($id)
            : ProformaInvoice::query()->find($id);

        if (! $model) {
            throw ValidationException::withMessages([
                'allocations' => ($type === 'invoice' ? 'Invoice' : 'PI').' tujuan alokasi tidak ditemukan.',
            ]);
        }

        return $model;
    }

    private function remainingDueFor(string $type, int $id, ?int $ignorePaymentId = null): float
    {
        if ($type === 'invoice') {
            $invoice = Invoice::query()->findOrFail($id);
            $used = (float) PaymentAllocation::query()
                ->where('invoice_id', $invoice->id)
                ->when($ignorePaymentId !== null, fn ($query) => $query->where('payment_id', '!=', $ignorePaymentId))
                ->sum('amount');

            return round(max(0, (float) $invoice->total_amount - $used), 2);
        }

        $pi = ProformaInvoice::query()
            ->with([
                'paymentAllocations',
                'invoices.paymentAllocations',
                'pelunasanDocument.paymentAllocations',
                'pelunasanDocument.invoices.paymentAllocations',
                'parentPi.paymentAllocations',
                'parentPi.invoices.paymentAllocations',
            ])
            ->findOrFail($id);

        return $pi->targetRemainingAmount($ignorePaymentId);
    }

    private function targetDisplayLabel(string $type, Invoice|ProformaInvoice $model): string
    {
        return $type === 'invoice'
            ? 'Invoice '.$model->invoice_no
            : 'PI '.$model->pi_no;
    }

    /**
     * @param  array<int, int|string>  $invoiceIds
     */
    private function refreshInvoicesByIds(array $invoiceIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $invoiceIds))));

        if ($ids === []) {
            return;
        }

        Invoice::query()
            ->whereIn('id', $ids)
            ->get()
            ->each(fn (Invoice $invoice) => $this->refreshInvoiceStatus($invoice));
    }

    private function nextNumber(Carbon $date): string
    {
        $numbers = Payment::query()
            ->where('payment_no', 'like', $this->numberLikePattern($date))
            ->lockForUpdate()
            ->pluck('payment_no')
            ->all();

        return $this->formatNumber($this->highestSequence($numbers, $date) + 1, $date);
    }

    /**
     * @param  array<int, string|null>  $numbers
     */
    private function highestSequence(array $numbers, Carbon $date): int
    {
        $roman = self::ROMAN_MONTHS[(int) $date->month] ?? (string) $date->month;
        $pattern = '/^(\d+)\/PAY\/'.self::NUMBER_CODE.'\/'.preg_quote($roman, '/').'\/'.$date->year.'$/';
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

        return sprintf('%03d/PAY/%s/%s/%d', $sequence, self::NUMBER_CODE, $roman, $date->year);
    }

    private function numberLikePattern(Carbon $date): string
    {
        $roman = self::ROMAN_MONTHS[(int) $date->month] ?? (string) $date->month;

        return '%/PAY/'.self::NUMBER_CODE.'/'.$roman.'/'.$date->year;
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
