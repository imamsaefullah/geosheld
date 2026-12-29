<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ProformaInvoice;
use App\Support\NumberInput;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class PaymentImportService
{
    public const MAX_ROWS = 2000;

    /**
     * Header template CSV yang diunduh pengguna.
     *
     * @var list<string>
     */
    public const TEMPLATE_HEADERS = [
        'tanggal',
        'nama_customer',
        'jumlah',
        'bank',
        'metode',
        'referensi',
        'no_pembayaran',
        'catatan',
        'no_invoice',
        'no_pi',
    ];

    /**
     * Alias header (sudah dinormalisasi) menuju nama kolom internal.
     *
     * @var array<string, list<string>>
     */
    private const HEADER_ALIASES = [
        'payment_date' => ['payment_date', 'tanggal', 'tgl', 'date', 'tanggal_pembayaran', 'transaction_date', 'tanggal_transaksi'],
        'customer_name' => ['customer_name', 'customer', 'nama_customer', 'nama', 'nasabah', 'pengirim', 'dari', 'nama_pengirim'],
        'amount' => ['amount', 'jumlah', 'nominal', 'nilai', 'nominal_masuk', 'jumlah_pembayaran', 'amount_idr', 'jumlah_kredit'],
        'credit' => ['credit', 'kredit', 'mutasi_kredit', 'mutasi_masuk', 'setoran', 'masuk'],
        'debit' => ['debit', 'debet', 'mutasi_debit', 'mutasi_keluar', 'penarikan', 'keluar'],
        'bank_code' => ['bank_code', 'bank', 'bank_sumber', 'kode_bank', 'sumber_dana'],
        'method' => ['method', 'metode', 'jenis_pembayaran'],
        'reference_no' => ['reference_no', 'referensi', 'no_referensi', 'nomor_referensi', 'no_slip', 'reference', 'ref'],
        'payment_no' => ['payment_no', 'no_pembayaran', 'nomor_pembayaran'],
        'note' => ['note', 'catatan', 'keterangan', 'uraian', 'deskripsi', 'berita', 'remark'],
        'invoice_no' => ['invoice_no', 'invoice', 'no_invoice', 'nomor_invoice', 'inv'],
        'pi_no' => ['pi_no', 'pi', 'no_pi', 'nomor_pi', 'proforma_no', 'proforma_invoice_no'],
    ];

    private const IMPORT_FIELDS = [
        'payment_date',
        'customer_name',
        'amount',
        'credit',
        'debit',
        'bank_code',
        'method',
        'reference_no',
        'payment_no',
        'note',
        'invoice_no',
        'pi_no',
    ];

    public function __construct(private readonly PaymentService $paymentService) {}

    public function templateContent(): string
    {
        return "\xEF\xBB\xBF".implode(',', self::TEMPLATE_HEADERS)."\r\n";
    }

    /**
     * Contoh baris untuk ditampilkan di halaman import (bukan bagian file template).
     *
     * @return list<array<string, string>>
     */
    public function sampleRows(): array
    {
        return [
            [
                'tanggal' => '2026-12-28',
                'nama_customer' => 'PT CONTOH SEJAHTERA',
                'jumlah' => '1.500.000',
                'bank' => 'bni',
                'metode' => 'transfer',
                'referensi' => 'BNI-28122026-001',
                'no_pembayaran' => '',
                'catatan' => 'Mutasi masuk BNI',
                'no_invoice' => '',
                'no_pi' => '',
            ],
            [
                'tanggal' => '28/12/2026',
                'nama_customer' => 'PT CONTOH SEJAHTERA',
                'jumlah' => '5.500.000,00',
                'bank' => 'BCA',
                'metode' => '',
                'referensi' => 'BCA-28122026-002',
                'no_pembayaran' => '',
                'catatan' => 'Pelunasan invoice',
                'no_invoice' => 'INV-001',
                'no_pi' => '',
            ],
        ];
    }

    /**
     * Import pembayaran dari file CSV mutasi bank.
     *
     * Baris yang valid langsung disimpan. Baris yang gagal dilewati dan
     * dikembalikan detail kesalahannya agar bisa diperbaiki lalu diimpor ulang.
     *
     * @return array{
     *     total_rows: int,
     *     imported: int,
     *     skipped: int,
     *     failed: int,
     *     warning_count: int,
     *     errors: list<array{line: int, message: string}>,
     *     warnings: list<array{line: int, message: string}>,
     *     created: list<string>
     * }
     */
    public function import(UploadedFile $file): array
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (! in_array($extension, ['csv', 'txt'], true)) {
            throw ValidationException::withMessages([
                'file' => 'File harus berformat CSV (.csv) atau teks (.txt).',
            ]);
        }

        $content = (string) file_get_contents($file->getRealPath());

        if (trim($content) === '') {
            throw ValidationException::withMessages([
                'file' => 'File CSV kosong.',
            ]);
        }

        $parsed = $this->parseCsv($content);

        if ($parsed['headers'] === []) {
            throw ValidationException::withMessages([
                'file' => 'Baris header CSV tidak ditemukan.',
            ]);
        }

        $columnMap = $this->mapHeaders($parsed['headers']);
        $missing = [];

        if (! isset($columnMap['payment_date'])) {
            $missing[] = 'tanggal / payment_date';
        }

        if (! isset($columnMap['amount']) && ! isset($columnMap['credit'])) {
            $missing[] = 'jumlah / amount / kredit';
        }

        if (! isset($columnMap['customer_name']) && ! isset($columnMap['invoice_no']) && ! isset($columnMap['pi_no'])) {
            $missing[] = 'nama_customer atau no_invoice/no_pi';
        }

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'file' => 'Kolom wajib tidak ditemukan pada header CSV: '.implode(', ', $missing).'. Silakan gunakan template CSV yang disediakan.',
            ]);
        }

        $rows = $parsed['rows'];

        if (count($rows) === 0) {
            throw ValidationException::withMessages([
                'file' => 'File CSV tidak memiliki baris data. Isi data di bawah baris header lalu unggah kembali.',
            ]);
        }

        if (count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages([
                'file' => 'Jumlah baris melebihi batas maksimal '.number_format(self::MAX_ROWS, 0, ',', '.').' baris per file. Pecah file menjadi beberapa bagian.',
            ]);
        }

        $customerMap = [];

        foreach (Customer::query()->withTrashed()->get(['id', 'name', 'deleted_at']) as $customer) {
            if ($customer->deleted_at !== null) {
                continue;
            }

            $customerMap[mb_strtolower(trim((string) $customer->name))] = (int) $customer->id;
        }

        $result = [
            'total_rows' => count($rows),
            'imported' => 0,
            'skipped' => 0,
            'failed' => 0,
            'warning_count' => 0,
            'errors' => [],
            'warnings' => [],
            'created' => [],
        ];

        $seenReferenceKeys = [];
        $seenPaymentNos = [];

        foreach ($rows as $row) {
            $line = $row['line'];
            $cells = $row['cells'];
            $raw = [];

            foreach (self::IMPORT_FIELDS as $field) {
                $index = $columnMap[$field] ?? null;
                $raw[$field] = $index !== null ? trim((string) ($cells[$index] ?? '')) : '';
            }

            // Lewati baris kosong yang hanya berisi pemisah.
            if (implode('', $raw) === '') {
                $result['total_rows']--;

                continue;
            }

            // Mutasi keluar (debit) bukan penerimaan pembayaran: lewati tanpa dianggap gagal.
            $amountText = $raw['amount'] !== '' ? $raw['amount'] : $raw['credit'];

            if ($amountText === '' && $raw['debit'] !== '') {
                $result['skipped']++;

                continue;
            }

            if ($amountText !== '') {
                $parsedAmount = $this->parseAmount($amountText);

                if ($parsedAmount !== null && $parsedAmount < 0) {
                    $result['skipped']++;

                    continue;
                }
            }

            try {
                $prepared = $this->prepareRow($raw, $customerMap, $seenReferenceKeys, $seenPaymentNos, $line);
                $payment = $this->paymentService->create($prepared['data']);
                $result['imported']++;
                $result['created'][] = $payment->payment_no;

                foreach ($prepared['warnings'] as $warning) {
                    $result['warnings'][] = ['line' => $line, 'message' => $warning];
                }
            } catch (ValidationException $exception) {
                $result['failed']++;
                $result['errors'][] = [
                    'line' => $line,
                    'message' => $this->firstErrorMessage($exception),
                ];
            } catch (\Throwable $exception) {
                $result['failed']++;
                $result['errors'][] = [
                    'line' => $line,
                    'message' => 'Gagal menyimpan baris: '.$exception->getMessage(),
                ];
            }
        }

        $result['warning_count'] = count($result['warnings']);

        return $result;
    }

    /**
     * @param  array<string, string>  $raw
     * @param  array<string, int>  $customerMap
     * @param  array<string, array{line: int, message: string}>  $seenReferenceKeys
     * @param  array<string, bool>  $seenPaymentNos
     * @return array{data: array<string, mixed>, warnings: list<string>}
     */
    private function prepareRow(
        array $raw,
        array $customerMap,
        array &$seenReferenceKeys,
        array &$seenPaymentNos,
        int $line,
    ): array {
        $warnings = [];

        $date = $this->parseDate($raw['payment_date']);

        if ($date === null) {
            throw ValidationException::withMessages([
                'payment_date' => 'Tanggal "'.$raw['payment_date'].'" tidak valid. Gunakan format YYYY-MM-DD atau DD/MM/YYYY.',
            ]);
        }

        $amountText = $raw['amount'] !== '' ? $raw['amount'] : $raw['credit'];
        $amount = $this->parseAmount($amountText);

        if ($amount === null || $amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Jumlah "'.$amountText.'" tidak valid. Gunakan angka lebih dari 0, mis. 1.500.000.',
            ]);
        }

        $amount = round($amount, 2);

        $bankCode = $this->normalizeBank($raw['bank_code']);

        if ($bankCode === false) {
            throw ValidationException::withMessages([
                'bank_code' => 'Bank "'.$raw['bank_code'].'" tidak dikenali. Gunakan bca, bni, mandiri, bri, atau lainnya.',
            ]);
        }

        $method = $this->normalizeMethod($raw['method']);

        if ($method === null) {
            throw ValidationException::withMessages([
                'method' => 'Metode "'.$raw['method'].'" tidak dikenali. Gunakan transfer, tunai, giro, atau lainnya.',
            ]);
        }

        $invoiceNo = $raw['invoice_no'];
        $piNo = $raw['pi_no'];

        if ($invoiceNo !== '' && $piNo !== '') {
            throw ValidationException::withMessages([
                'allocation' => 'Isi salah satu saja: no_invoice atau no_pi.',
            ]);
        }

        $paymentNo = $raw['payment_no'];

        if (mb_strlen($paymentNo) > 100) {
            throw ValidationException::withMessages([
                'payment_no' => 'No. pembayaran maksimal 100 karakter.',
            ]);
        }

        if ($paymentNo !== '') {
            if (isset($seenPaymentNos[$paymentNo]) || Payment::query()->where('payment_no', $paymentNo)->exists()) {
                throw ValidationException::withMessages([
                    'payment_no' => 'No. pembayaran "'.$paymentNo.'" sudah ada.',
                ]);
            }
        }

        $referenceNo = $raw['reference_no'];

        if (mb_strlen($referenceNo) > 150) {
            throw ValidationException::withMessages([
                'reference_no' => 'Referensi maksimal 150 karakter.',
            ]);
        }

        $duplicateKey = null;

        if ($referenceNo !== '') {
            $duplicateKey = mb_strtolower($referenceNo).'|'.$date->toDateString().'|'.number_format($amount, 2, '.', '');

            if (isset($seenReferenceKeys[$duplicateKey])) {
                throw ValidationException::withMessages([
                    'reference_no' => 'Referensi "'.$referenceNo.'" dengan tanggal dan nominal yang sama duplikat di dalam file (baris '.$seenReferenceKeys[$duplicateKey]['line'].').',
                ]);
            }

            $existingDuplicate = Payment::query()
                ->where('reference_no', $referenceNo)
                ->whereDate('payment_date', $date->toDateString())
                ->where('amount', $amount)
                ->exists();

            if ($existingDuplicate) {
                throw ValidationException::withMessages([
                    'reference_no' => 'Pembayaran dengan referensi "'.$referenceNo.'", tanggal '.$date->format('d/m/Y').', dan nominal tersebut sudah tercatat (kemungkinan duplikat mutasi).',
                ]);
            }
        }

        $customerName = $raw['customer_name'];
        $customerId = null;
        $allocations = [];

        if ($invoiceNo !== '') {
            $invoice = Invoice::query()->with(['paymentAllocations', 'customer:id,name'])->where('invoice_no', $invoiceNo)->first();

            if ($invoice === null) {
                $warnings[] = "Invoice {$invoiceNo} tidak ditemukan; pembayaran disimpan tanpa alokasi.";
            } else {
                if ($customerName === '') {
                    $customerName = (string) $invoice->customer_name;
                }

                if ($invoice->customer_id) {
                    $customerId = (int) $invoice->customer_id;
                }

                $remainingDue = $invoice->remainingAmount();

                if ($remainingDue <= 0.004) {
                    $warnings[] = "Invoice {$invoiceNo} sudah lunas; pembayaran disimpan tanpa alokasi (kredit customer).";
                } else {
                    $allocate = round(min($amount, $remainingDue), 2);

                    if ($allocate > 0.004) {
                        $allocations[] = ['target' => 'invoice:'.$invoice->id, 'amount' => $allocate];
                    }

                    if ($amount > $allocate + 0.004) {
                        $warnings[] = "Nominal pembayaran melebihi sisa tagihan Invoice {$invoiceNo}; sisa Rp ".NumberInput::rupiah($amount - $allocate).' disimpan sebagai kredit customer.';
                    }
                }
            }
        } elseif ($piNo !== '') {
            $pi = ProformaInvoice::query()
                ->with([
                    'paymentAllocations',
                    'invoices.paymentAllocations',
                    'pelunasanDocument.paymentAllocations',
                    'pelunasanDocument.invoices.paymentAllocations',
                    'parentPi.paymentAllocations',
                    'parentPi.invoices.paymentAllocations',
                    'customer:id,name',
                ])
                ->where('pi_no', $piNo)
                ->first();

            if ($pi === null) {
                $warnings[] = "PI {$piNo} tidak ditemukan; pembayaran disimpan tanpa alokasi.";
            } else {
                if ($customerName === '') {
                    $customerName = (string) $pi->customer_name;
                }

                if ($pi->customer_id) {
                    $customerId = (int) $pi->customer_id;
                }

                $remainingDue = $pi->targetRemainingAmount();

                // Bila DP pada PI induk sudah lunas, arahkan pembayaran ke PI Pelunasan miliknya.
                if ($remainingDue <= 0.004 && ! $pi->isPelunasanDocument() && $pi->pelunasanDocument) {
                    $child = $pi->pelunasanDocument;

                    if ($child->targetRemainingAmount() > 0.004) {
                        $pi = $child;
                        $remainingDue = $pi->targetRemainingAmount();
                    }
                }

                $targetPiNo = $pi->pi_no;

                if ($remainingDue <= 0.004) {
                    $warnings[] = "PI {$targetPiNo} sudah lunas; pembayaran disimpan tanpa alokasi (kredit customer).";
                } else {
                    $allocate = round(min($amount, $remainingDue), 2);

                    if ($allocate > 0.004) {
                        $allocations[] = ['target' => 'pi:'.$pi->id, 'amount' => $allocate];
                    }

                    if ($amount > $allocate + 0.004) {
                        $warnings[] = "Nominal pembayaran melebihi sisa tagihan PI {$targetPiNo}; sisa Rp ".NumberInput::rupiah($amount - $allocate).' disimpan sebagai kredit customer.';
                    }
                }
            }
        }

        if ($customerName === '') {
            throw ValidationException::withMessages([
                'customer_name' => 'Nama customer wajib diisi.',
            ]);
        }

        if (mb_strlen($customerName) > 255) {
            throw ValidationException::withMessages([
                'customer_name' => 'Nama customer maksimal 255 karakter.',
            ]);
        }

        if ($customerId === null) {
            $customerId = $customerMap[mb_strtolower(trim($customerName))] ?? null;

            if ($customerId === null) {
                $warnings[] = "Customer \"{$customerName}\" belum ada di master customer; disimpan sebagai nama customer manual.";
            }
        }

        if ($referenceNo !== '' && $duplicateKey !== null) {
            $seenReferenceKeys[$duplicateKey] = ['line' => $line, 'message' => ''];
        }

        if ($paymentNo !== '') {
            $seenPaymentNos[$paymentNo] = true;
        }

        $note = $raw['note'];

        if (mb_strlen($note) > 2000) {
            $note = mb_substr($note, 0, 2000);
            $warnings[] = 'Catatan dipotong menjadi 2000 karakter.';
        }

        $data = [
            'payment_no' => $paymentNo,
            'payment_date' => $date->toDateString(),
            'customer_id' => $customerId,
            'customer_name' => $customerName,
            'bank_code' => $bankCode,
            'method' => $method,
            'reference_no' => $referenceNo !== '' ? $referenceNo : null,
            'amount' => $amount,
            'note' => $note !== '' ? $note : null,
            'allocations' => $allocations,
        ];

        return ['data' => $data, 'warnings' => $warnings];
    }

    private function parseDate(string $value): ?Carbon
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        // Serial tanggal Excel (mis. 46384) bila sel diekspor sebagai angka.
        if (is_numeric($value) && (float) $value > 20000 && (float) $value < 80000) {
            return Carbon::create(1899, 12, 30, 0, 0, 0)->addDays((int) $value)->startOfDay();
        }

        foreach (['Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y', 'm/d/Y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value);

                if ($date !== false && $date->format($format) === $value) {
                    return $date->startOfDay();
                }
            } catch (\Throwable) {
                // Coba format berikutnya.
            }
        }

        return null;
    }

    /**
     * Parse nominal dari berbagai format ekspor bank / Excel.
     */
    private function parseAmount(string $value): ?float
    {
        $text = trim($value);

        if ($text === '') {
            return null;
        }

        $text = preg_replace('/^rp\.?\s*/i', '', $text) ?? $text;
        $text = str_replace(["\xc2\xa0", ' '], '', $text);

        $negative = false;

        if (preg_match('/^\((.*)\)$/', $text, $matches) === 1) {
            $negative = true;
            $text = $matches[1];
        }

        if (str_starts_with($text, '-')) {
            $negative = true;
            $text = substr($text, 1);
        }

        $hasDot = str_contains($text, '.');
        $hasComma = str_contains($text, ',');

        if ($hasDot && $hasComma) {
            if (strrpos($text, ',') > strrpos($text, '.')) {
                // Format Indonesia: 1.500.000,00
                $text = str_replace('.', '', $text);
                $text = str_replace(',', '.', $text);
            } else {
                // Format Inggris: 1,500,000.00
                $text = str_replace(',', '', $text);
            }
        } elseif ($hasComma) {
            if (preg_match('/^\d{1,3}(,\d{3})+$/', $text) === 1) {
                $text = str_replace(',', '', $text);
            } else {
                $text = str_replace(',', '.', $text);
            }
        } elseif ($hasDot) {
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $text) === 1) {
                $text = str_replace('.', '', $text);
            }
        }

        if (preg_match('/^\d+(\.\d+)?$/', $text) !== 1) {
            return null;
        }

        $amount = (float) $text;

        return $negative ? -$amount : $amount;
    }

    /**
     * @return string|null|false Null bila kosong, false bila tidak dikenali.
     */
    private function normalizeBank(string $value): string|null|false
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        $normalized = mb_strtolower(preg_replace('/\s+/', ' ', $value) ?? $value);
        $normalized = trim(preg_replace('/^bank\s+/', '', $normalized) ?? $normalized);

        if (array_key_exists($normalized, Payment::BANKS)) {
            return $normalized;
        }

        foreach (Payment::BANKS as $code => $label) {
            if (mb_strtolower($label) === $normalized) {
                return $code;
            }
        }

        if (in_array($normalized, ['lain', 'lainnya', 'other', 'others'], true)) {
            return 'lainnya';
        }

        return false;
    }

    private function normalizeMethod(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return Payment::METHOD_TRANSFER;
        }

        $normalized = mb_strtolower(preg_replace('/\s+/', ' ', $value) ?? $value);

        $aliases = [
            'transfer' => Payment::METHOD_TRANSFER,
            'transfer bank' => Payment::METHOD_TRANSFER,
            'bank transfer' => Payment::METHOD_TRANSFER,
            'tf' => Payment::METHOD_TRANSFER,
            'tunai' => Payment::METHOD_CASH,
            'cash' => Payment::METHOD_CASH,
            'giro' => Payment::METHOD_GIRO,
            'cek' => Payment::METHOD_GIRO,
            'cek/giro' => Payment::METHOD_GIRO,
            'lainnya' => Payment::METHOD_OTHER,
            'lain' => Payment::METHOD_OTHER,
            'other' => Payment::METHOD_OTHER,
        ];

        if (isset($aliases[$normalized])) {
            return $aliases[$normalized];
        }

        foreach (Payment::METHODS as $code => $label) {
            if (mb_strtolower($label) === $normalized) {
                return $code;
            }
        }

        return null;
    }

    /**
     * @return array{headers: list<string>, rows: list<array{line: int, cells: list<string>}>}
     */
    private function parseCsv(string $content): array
    {
        if (str_starts_with($content, "\xFF\xFE")) {
            $content = (string) mb_convert_encoding(substr($content, 2), 'UTF-8', 'UTF-16LE');
        } elseif (str_starts_with($content, "\xFE\xFF")) {
            $content = (string) mb_convert_encoding(substr($content, 2), 'UTF-8', 'UTF-16BE');
        } else {
            if (str_starts_with($content, "\xEF\xBB\xBF")) {
                $content = substr($content, 3);
            }

            if (! mb_check_encoding($content, 'UTF-8')) {
                $content = (string) mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
            }
        }

        $content = str_replace(["\r\n", "\r"], "\n", $content);
        $lines = explode("\n", $content);
        $delimiter = ',';
        $lineOffset = 0;

        $firstNonEmptyIndex = null;

        foreach ($lines as $index => $line) {
            if (trim($line) !== '') {
                $firstNonEmptyIndex = $index;

                break;
            }
        }

        if ($firstNonEmptyIndex !== null) {
            $firstLine = trim($lines[$firstNonEmptyIndex]);

            if (preg_match('/^sep=(.)$/i', $firstLine, $matches) === 1) {
                $delimiter = $matches[1];
                unset($lines[$firstNonEmptyIndex]);
                $lines = array_values($lines);
                $lineOffset = 1;
            } else {
                $counts = [
                    ',' => substr_count($firstLine, ','),
                    ';' => substr_count($firstLine, ';'),
                    "\t" => substr_count($firstLine, "\t"),
                ];
                arsort($counts);
                $candidate = array_key_first($counts);

                if ($candidate !== null && $counts[$candidate] > 0) {
                    $delimiter = $candidate;
                }
            }
        }

        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            return ['headers' => [], 'rows' => []];
        }

        fwrite($stream, implode("\n", $lines));
        rewind($stream);

        $headers = [];
        $rows = [];
        $lineNumber = $lineOffset;

        while (($cells = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            $lineNumber++;

            if ($cells === [null] || (count($cells) === 1 && trim((string) $cells[0]) === '')) {
                continue;
            }

            $normalizedCells = array_map(fn ($cell) => trim((string) ($cell ?? '')), $cells);

            if ($headers === []) {
                $headers = array_map(fn (string $header) => $this->normalizeHeader($header), $normalizedCells);

                continue;
            }

            $rows[] = ['line' => $lineNumber, 'cells' => $normalizedCells];
        }

        fclose($stream);

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * @param  list<string>  $headers
     * @return array<string, int>
     */
    private function mapHeaders(array $headers): array
    {
        $lookup = [];

        foreach (self::HEADER_ALIASES as $field => $aliases) {
            foreach ($aliases as $alias) {
                $lookup[$alias] = $field;
            }
        }

        $columnMap = [];

        foreach ($headers as $index => $header) {
            if ($header === '' || ! isset($lookup[$header])) {
                continue;
            }

            $field = $lookup[$header];

            if (! array_key_exists($field, $columnMap)) {
                $columnMap[$field] = $index;
            }
        }

        return $columnMap;
    }

    private function normalizeHeader(string $header): string
    {
        $header = mb_strtolower(trim($header));
        $header = preg_replace('/[^a-z0-9]+/', '_', $header) ?? $header;

        return trim($header, '_');
    }

    private function firstErrorMessage(ValidationException $exception): string
    {
        foreach ($exception->errors() as $messages) {
            if (is_array($messages) && isset($messages[0])) {
                return (string) $messages[0];
            }
        }

        return $exception->getMessage();
    }
}
