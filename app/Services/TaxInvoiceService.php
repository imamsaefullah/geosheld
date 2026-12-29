<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\ProformaInvoice;
use App\Models\TaxInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaxInvoiceService
{
    /**
     * Tipe Faktur Pajak yang masih bisa diterbitkan untuk PI.
     *
     * @return array<int, array{type: string, label: string, percent: float, subtotal: float, dpp_amount: float, ppn_amount: float, total_amount: float}>
     */
    public function availableTypes(ProformaInvoice $proformaInvoice): array
    {
        if ($proformaInvoice->isPelunasanDocument()) {
            return [];
        }

        $existing = $proformaInvoice->taxInvoices()->pluck('type')->all();
        $types = $proformaInvoice->tax_invoice_mode === ProformaInvoice::TAX_MODE_FULL
            ? [TaxInvoice::TYPE_FULL]
            : [TaxInvoice::TYPE_DP, TaxInvoice::TYPE_SETTLEMENT];

        $available = [];

        foreach ($types as $type) {
            if (in_array($type, $existing, true)) {
                continue;
            }

            $allocation = $proformaInvoice->allocationFor($type);

            if ($allocation['total_amount'] <= 0) {
                continue;
            }

            $available[] = array_merge($allocation, [
                'type' => $type,
                'label' => match ($type) {
                    TaxInvoice::TYPE_DP => 'Faktur Pajak DP '.$proformaInvoice->dpPercentLabel(),
                    TaxInvoice::TYPE_SETTLEMENT => 'Faktur Pajak Pelunasan '.$proformaInvoice->settlementPercentLabel(),
                    default => 'Faktur Pajak Full 100%',
                },
            ]);
        }

        return $available;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(ProformaInvoice $proformaInvoice, array $data): TaxInvoice
    {
        return DB::transaction(function () use ($proformaInvoice, $data): TaxInvoice {
            $pi = ProformaInvoice::query()
                ->whereKey($proformaInvoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            $type = (string) ($data['type'] ?? '');

            $this->ensureTypeAllowed($pi, $type);

            $allocation = $pi->allocationFor($type);

            if ($allocation['total_amount'] <= 0) {
                throw ValidationException::withMessages([
                    'type' => 'Nilai Faktur Pajak untuk tahap ini tidak tersedia.',
                ]);
            }

            $existing = TaxInvoice::query()
                ->where('proforma_invoice_id', $pi->id)
                ->where('type', $type)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'type' => 'Faktur Pajak untuk tahap ini sudah diterbitkan.',
                ]);
            }

            $invoiceId = $this->resolveLinkedInvoiceId($pi, $type);

            return TaxInvoice::query()->create([
                'proforma_invoice_id' => $pi->id,
                'invoice_id' => $invoiceId,
                'type' => $type,
                'tax_invoice_no' => trim((string) $data['tax_invoice_no']),
                'tax_invoice_date' => $data['tax_invoice_date'],
                'customer_npwp' => $this->nullableTrim($data['customer_npwp'] ?? null) ?: $pi->customer_npwp,
                'dpp_amount' => $allocation['dpp_amount'],
                'ppn_amount' => $allocation['ppn_amount'],
                'total_amount' => $allocation['total_amount'],
                'status' => 'issued',
                'notes' => $this->nullableTrim($data['notes'] ?? null),
            ]);
        });
    }

    public function delete(TaxInvoice $taxInvoice): void
    {
        $taxInvoice->delete();
    }

    private function ensureTypeAllowed(ProformaInvoice $pi, string $type): void
    {
        if ($pi->isPelunasanDocument()) {
            $parentNo = $pi->parentPi()->value('pi_no');

            throw ValidationException::withMessages([
                'type' => 'Faktur Pajak tidak dapat diterbitkan dari PI Pelunasan. Gunakan PI induk'.($parentNo ? ' '.$parentNo : '').'.',
            ]);
        }

        if ($pi->tax_invoice_mode === ProformaInvoice::TAX_MODE_FULL) {
            if ($type !== TaxInvoice::TYPE_FULL) {
                throw ValidationException::withMessages([
                    'type' => 'PI ini memakai mode FK Full, jadi hanya Faktur Pajak Full yang dapat diterbitkan.',
                ]);
            }

            return;
        }

        if (! in_array($type, [TaxInvoice::TYPE_DP, TaxInvoice::TYPE_SETTLEMENT], true)) {
            throw ValidationException::withMessages([
                'type' => 'PI ini memakai mode FK Split, jadi pilih Faktur Pajak DP atau Pelunasan.',
            ]);
        }

        if ($type === TaxInvoice::TYPE_DP && (float) $pi->dp_percent <= 0) {
            throw ValidationException::withMessages([
                'type' => 'PI ini tidak memiliki DP, jadi Faktur Pajak DP tidak dapat diterbitkan.',
            ]);
        }
    }

    private function resolveLinkedInvoiceId(ProformaInvoice $pi, string $type): ?int
    {
        $query = Invoice::query()->where('proforma_invoice_id', $pi->id);

        if ($type === TaxInvoice::TYPE_FULL) {
            $invoice = (clone $query)->where('invoice_type', Invoice::TYPE_SETTLEMENT)->first()
                ?? (clone $query)->where('invoice_type', Invoice::TYPE_FULL)->first();
        } else {
            $invoice = (clone $query)->where('invoice_type', $type)->first();
        }

        return $invoice?->id;
    }

    private function nullableTrim(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text === '' ? null : $text;
    }
}
