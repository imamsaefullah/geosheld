<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\ProformaInvoice;
use Illuminate\Support\Carbon;

class OutstandingService
{
    public const AGING_BUCKETS = [
        '0_30' => '0–30 hari',
        '31_60' => '31–60 hari',
        '61_90' => '61–90 hari',
        'over_90' => '> 90 hari',
    ];

    /**
     * Laporan outstanding / piutang customer untuk Invoice dan PI.
     *
     * Nilai PI yang sudah memiliki invoice tidak dihitung dua kali:
     * - Outstanding invoice = sisa tagihan seluruh invoice yang belum lunas.
     * - Outstanding PI = sisa PI yang belum tertutup invoice (belum ditagihkan).
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     invoices: list<array<string, mixed>>,
     *     proforma_invoices: list<array<string, mixed>>,
     *     customers: list<array<string, mixed>>,
     *     summary: array<string, mixed>,
     *     aging: array<string, float>,
     *     filters: array{q: string, type: string, aging: string}
     * }
     */
    public function report(array $filters = []): array
    {
        $normalizedFilters = $this->normalizeFilters($filters);
        $search = mb_strtolower($normalizedFilters['q']);
        $today = Carbon::today();

        $invoices = Invoice::query()
            ->with(['paymentAllocations', 'proformaInvoice:id,pi_no'])
            ->orderBy('invoice_date')
            ->orderBy('invoice_no')
            ->get();

        $invoiceRows = [];

        foreach ($invoices as $invoice) {
            $remaining = $invoice->remainingAmount();

            if ($remaining <= 0.004) {
                continue;
            }

            if ($normalizedFilters['type'] === 'pi') {
                continue;
            }

            if (! $this->matchesSearch($search, [
                $invoice->invoice_no,
                $invoice->customer_name,
                $invoice->po_no,
                $invoice->proformaInvoice?->pi_no,
            ])) {
                continue;
            }

            $ageDays = $this->ageDays($invoice->invoice_date, $today);
            $bucket = $this->agingBucket($ageDays);

            if ($normalizedFilters['aging'] !== '' && $normalizedFilters['aging'] !== $bucket) {
                continue;
            }

            $invoiceRows[] = [
                'invoice' => $invoice,
                'age_days' => $ageDays,
                'age_bucket' => $bucket,
                'age_label' => self::AGING_BUCKETS[$bucket],
                'total' => round((float) $invoice->total_amount, 2),
                'paid' => $invoice->paidAmount(),
                'remaining' => $remaining,
                'status_label' => $invoice->paymentStatusLabel(),
                'status_class' => $invoice->paymentStatusBadgeClass(),
            ];
        }

        // PI Pelunasan adalah dokumen turunan dari PI induk; nilai kesepakatan dihitung sekali di PI induk.
        $proformaInvoices = ProformaInvoice::query()
            ->where('document_type', '!=', ProformaInvoice::DOCUMENT_PELUNASAN)
            ->whereNull('parent_pi_id')
            ->with([
                'paymentAllocations',
                'invoices.paymentAllocations',
                'pelunasanDocument',
                'pelunasanDocument.paymentAllocations',
                'pelunasanDocument.invoices.paymentAllocations',
            ])
            ->orderBy('pi_date')
            ->orderBy('pi_no')
            ->get();

        $piRows = [];

        foreach ($proformaInvoices as $pi) {
            $remaining = $pi->remainingAmount();

            if ($remaining <= 0.004) {
                continue;
            }

            if ($normalizedFilters['type'] === 'invoice') {
                continue;
            }

            $invoicedOutstanding = round((float) $pi->invoices->sum(
                fn (Invoice $invoice) => $invoice->remainingAmount()
            ), 2);
            $unbilled = round(max(0, $remaining - $invoicedOutstanding), 2);

            // PI yang seluruh sisanya sudah tertagih lewat invoice sudah terwakili di daftar invoice.
            if ($unbilled <= 0.004) {
                continue;
            }

            if (! $this->matchesSearch($search, [
                $pi->pi_no,
                $pi->pelunasanDocument?->pi_no,
                $pi->customer_name,
                $pi->po_no,
            ])) {
                continue;
            }

            $ageDays = $this->ageDays($pi->pi_date, $today);
            $bucket = $this->agingBucket($ageDays);

            if ($normalizedFilters['aging'] !== '' && $normalizedFilters['aging'] !== $bucket) {
                continue;
            }

            $piRows[] = [
                'pi' => $pi,
                'age_days' => $ageDays,
                'age_bucket' => $bucket,
                'age_label' => self::AGING_BUCKETS[$bucket],
                'total' => round((float) $pi->total_amount, 2),
                'paid' => $pi->paidAmount(),
                'remaining' => $remaining,
                'invoiced_outstanding' => $invoicedOutstanding,
                'unbilled' => $unbilled,
                'invoice_count' => $pi->invoices->count(),
            ];
        }

        $invoiceOutstanding = round(array_sum(array_column($invoiceRows, 'remaining')), 2);
        $piOutstanding = round(array_sum(array_column($piRows, 'unbilled')), 2);
        $totalOutstanding = round($invoiceOutstanding + $piOutstanding, 2);

        $aging = array_fill_keys(array_keys(self::AGING_BUCKETS), 0.0);

        foreach ($invoiceRows as $row) {
            $aging[$row['age_bucket']] = round($aging[$row['age_bucket']] + $row['remaining'], 2);
        }

        foreach ($piRows as $row) {
            $aging[$row['age_bucket']] = round($aging[$row['age_bucket']] + $row['unbilled'], 2);
        }

        $customers = $this->groupByCustomer($invoiceRows, $piRows);

        return [
            'invoices' => $invoiceRows,
            'proforma_invoices' => $piRows,
            'customers' => $customers,
            'summary' => [
                'total_outstanding' => $totalOutstanding,
                'invoice_outstanding' => $invoiceOutstanding,
                'pi_outstanding' => $piOutstanding,
                'customer_count' => count($customers),
                'invoice_count' => count($invoiceRows),
                'pi_count' => count($piRows),
            ],
            'aging' => $aging,
            'filters' => $normalizedFilters,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(array $filters = []): string
    {
        $report = $this->report($filters);
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            return '';
        }

        fwrite($stream, "\xEF\xBB\xBF");

        fputcsv($stream, [
            'Tipe Dokumen',
            'Nomor',
            'Tanggal',
            'Umur (hari)',
            'Customer',
            'Total',
            'Dibayar',
            'Outstanding',
            'Keterangan',
        ], ',', '"', '');

        foreach ($report['invoices'] as $row) {
            $invoice = $row['invoice'];

            fputcsv($stream, [
                'Invoice',
                $invoice->invoice_no,
                $invoice->invoice_date?->format('Y-m-d'),
                $row['age_days'],
                $invoice->customer_name,
                number_format($row['total'], 2, '.', ''),
                number_format($row['paid'], 2, '.', ''),
                number_format($row['remaining'], 2, '.', ''),
                $row['status_label'],
            ], ',', '"', '');
        }

        foreach ($report['proforma_invoices'] as $row) {
            $pi = $row['pi'];
            $note = 'Sisa PI Rp '.number_format($row['remaining'], 2, '.', '')
                .'; sudah ditagihkan lewat invoice Rp '.number_format($row['invoiced_outstanding'], 2, '.', '');

            fputcsv($stream, [
                'PI (belum ditagihkan)',
                $pi->pi_no,
                $pi->pi_date?->format('Y-m-d'),
                $row['age_days'],
                $pi->customer_name,
                number_format($row['total'], 2, '.', ''),
                number_format($row['paid'], 2, '.', ''),
                number_format($row['unbilled'], 2, '.', ''),
                $note,
            ], ',', '"', '');
        }

        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        return (string) $content;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{q: string, type: string, aging: string}
     */
    private function normalizeFilters(array $filters): array
    {
        $type = (string) ($filters['type'] ?? '');
        $aging = (string) ($filters['aging'] ?? '');

        return [
            'q' => trim((string) ($filters['q'] ?? '')),
            'type' => in_array($type, ['invoice', 'pi'], true) ? $type : '',
            'aging' => array_key_exists($aging, self::AGING_BUCKETS) ? $aging : '',
        ];
    }

    /**
     * @param  array<int, string|null>  $haystacks
     */
    private function matchesSearch(string $search, array $haystacks): bool
    {
        if ($search === '') {
            return true;
        }

        foreach ($haystacks as $haystack) {
            if ($haystack !== null && $haystack !== '' && str_contains(mb_strtolower((string) $haystack), $search)) {
                return true;
            }
        }

        return false;
    }

    private function ageDays(mixed $date, Carbon $today): int
    {
        if ($date === null) {
            return 0;
        }

        $documentDate = $date instanceof \DateTimeInterface
            ? Carbon::instance($date)->startOfDay()
            : Carbon::parse((string) $date)->startOfDay();

        return max(0, (int) $documentDate->diffInDays($today, false));
    }

    private function agingBucket(int $ageDays): string
    {
        if ($ageDays <= 30) {
            return '0_30';
        }

        if ($ageDays <= 60) {
            return '31_60';
        }

        if ($ageDays <= 90) {
            return '61_90';
        }

        return 'over_90';
    }

    /**
     * @param  list<array<string, mixed>>  $invoiceRows
     * @param  list<array<string, mixed>>  $piRows
     * @return list<array<string, mixed>>
     */
    private function groupByCustomer(array $invoiceRows, array $piRows): array
    {
        $groups = [];

        foreach ($invoiceRows as $row) {
            $invoice = $row['invoice'];
            $key = $this->customerKey($invoice->customer_id, $invoice->customer_name);
            $groups[$key] ??= $this->emptyCustomerRow((int) ($invoice->customer_id ?? 0), (string) $invoice->customer_name);

            $groups[$key]['invoice_outstanding'] = round($groups[$key]['invoice_outstanding'] + $row['remaining'], 2);
            $groups[$key]['invoice_count']++;
            $groups[$key]['oldest_days'] = max($groups[$key]['oldest_days'], $row['age_days']);
        }

        foreach ($piRows as $row) {
            $pi = $row['pi'];
            $key = $this->customerKey($pi->customer_id, $pi->customer_name);
            $groups[$key] ??= $this->emptyCustomerRow((int) ($pi->customer_id ?? 0), (string) $pi->customer_name);

            $groups[$key]['pi_outstanding'] = round($groups[$key]['pi_outstanding'] + $row['unbilled'], 2);
            $groups[$key]['pi_count']++;
            $groups[$key]['oldest_days'] = max($groups[$key]['oldest_days'], $row['age_days']);
        }

        $customers = array_map(function (array $group): array {
            $group['total_outstanding'] = round($group['invoice_outstanding'] + $group['pi_outstanding'], 2);
            $group['oldest_bucket'] = $this->agingBucket((int) $group['oldest_days']);
            $group['oldest_label'] = self::AGING_BUCKETS[$group['oldest_bucket']];

            return $group;
        }, array_values($groups));

        usort($customers, function (array $a, array $b): int {
            return [$b['total_outstanding'], $a['customer_name']] <=> [$a['total_outstanding'], $b['customer_name']];
        });

        return $customers;
    }

    private function customerKey(?int $customerId, ?string $name): string
    {
        if ($customerId !== null && $customerId > 0) {
            return 'id:'.$customerId;
        }

        return 'name:'.mb_strtolower(trim((string) $name));
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyCustomerRow(int $customerId, string $customerName): array
    {
        return [
            'customer_id' => $customerId > 0 ? $customerId : null,
            'customer_name' => trim($customerName) !== '' ? trim($customerName) : 'Tanpa nama customer',
            'invoice_outstanding' => 0.0,
            'pi_outstanding' => 0.0,
            'total_outstanding' => 0.0,
            'invoice_count' => 0,
            'pi_count' => 0,
            'oldest_days' => 0,
            'oldest_bucket' => '0_30',
            'oldest_label' => self::AGING_BUCKETS['0_30'],
        ];
    }
}
