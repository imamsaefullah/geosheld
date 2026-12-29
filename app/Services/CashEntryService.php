<?php

namespace App\Services;

use App\Models\CashEntry;
use App\Support\NumberInput;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CashEntryService
{
    private const NUMBER_CODE = 'SCPD';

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
        $numbers = CashEntry::query()
            ->where('entry_no', 'like', $this->numberLikePattern($date))
            ->pluck('entry_no')
            ->all();

        return $this->formatNumber($this->highestSequence($numbers, $date) + 1, $date);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): CashEntry
    {
        return DB::transaction(function () use ($data): CashEntry {
            $date = $this->resolveDate($data['entry_date'] ?? null);
            $entryNo = trim((string) ($data['entry_no'] ?? ''));

            if ($entryNo === '') {
                $entryNo = $this->nextNumber($date);
            }

            $entry = CashEntry::query()->create([
                'entry_no' => $entryNo,
                'entry_date' => $date->toDateString(),
                'type' => (string) ($data['type'] ?? CashEntry::TYPE_IN),
                'category' => $this->nullableTrim($data['category'] ?? null),
                'description' => trim((string) ($data['description'] ?? '')),
                'amount' => round((float) NumberInput::normalize($data['amount'] ?? 0), 2),
                'method' => (string) ($data['method'] ?? 'tunai'),
                'bank_code' => filled($data['bank_code'] ?? null) ? (string) $data['bank_code'] : null,
                'reference_no' => $this->nullableTrim($data['reference_no'] ?? null),
                'note' => $this->nullableTrim($data['note'] ?? null),
                'created_by' => auth()->id(),
            ]);

            return $entry->load('creator:id,name');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(CashEntry $entry, array $data): CashEntry
    {
        return DB::transaction(function () use ($entry, $data): CashEntry {
            $locked = CashEntry::query()->whereKey($entry->id)->lockForUpdate()->firstOrFail();
            $date = $this->resolveDate($data['entry_date'] ?? null);
            $entryNo = trim((string) ($data['entry_no'] ?? ''));

            if ($entryNo === '') {
                $entryNo = $locked->entry_no;
            }

            $locked->fill([
                'entry_no' => $entryNo,
                'entry_date' => $date->toDateString(),
                'type' => (string) ($data['type'] ?? $locked->type),
                'category' => $this->nullableTrim($data['category'] ?? null),
                'description' => trim((string) ($data['description'] ?? '')),
                'amount' => round((float) NumberInput::normalize($data['amount'] ?? 0), 2),
                'method' => (string) ($data['method'] ?? $locked->method),
                'bank_code' => filled($data['bank_code'] ?? null) ? (string) $data['bank_code'] : null,
                'reference_no' => $this->nullableTrim($data['reference_no'] ?? null),
                'note' => $this->nullableTrim($data['note'] ?? null),
            ]);
            $locked->save();

            return $locked->load('creator:id,name');
        });
    }

    public function delete(CashEntry $entry): void
    {
        $entry->delete();
    }

    /**
     * Laporan buku kas: daftar entri terfilter, ringkasan, saldo berjalan,
     * dan saldo sebelum periode (bila filter tanggal mulai dipakai).
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     entries: LengthAwarePaginator<int, CashEntry>,
     *     summary: array{income: float, expense: float, net: float, count: int, current_balance: float, opening_balance: float, closing_balance: float},
     *     runningBalances: array<int, float>,
     *     filters: array{q: string, type: string, method: string, date_from: string, date_to: string}
     * }
     */
    public function report(array $filters = [], int $perPage = 15): array
    {
        $normalized = $this->normalizeFilters($filters);

        $query = CashEntry::query()->with('creator:id,name');

        if ($normalized['q'] !== '') {
            $search = $normalized['q'];
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('entry_no', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%");
            });
        }

        if ($normalized['type'] !== '') {
            $query->where('type', $normalized['type']);
        }

        if ($normalized['method'] !== '') {
            $query->where('method', $normalized['method']);
        }

        if ($normalized['date_from'] !== '') {
            $query->whereDate('entry_date', '>=', $normalized['date_from']);
        }

        if ($normalized['date_to'] !== '') {
            $query->whereDate('entry_date', '<=', $normalized['date_to']);
        }

        $count = (clone $query)->count();
        $income = round((float) (clone $query)->where('type', CashEntry::TYPE_IN)->sum('amount'), 2);
        $expense = round((float) (clone $query)->where('type', CashEntry::TYPE_OUT)->sum('amount'), 2);

        // Hitung saldo berjalan seluruh entri (tanpa filter) agar saldo setelah tiap transaksi selalu akurat.
        $allEntries = CashEntry::query()
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get(['id', 'entry_date', 'type', 'amount']);

        $runningBalances = [];
        $balance = 0.0;
        $openingBalance = 0.0;

        foreach ($allEntries as $entry) {
            $balance = round($balance + $entry->signedAmount(), 2);
            $runningBalances[(int) $entry->id] = $balance;

            if ($normalized['date_from'] !== '' && $entry->entry_date->format('Y-m-d') < $normalized['date_from']) {
                $openingBalance = $balance;
            }
        }

        $entries = $query
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $net = round($income - $expense, 2);
        $closingBalance = $normalized['date_from'] !== ''
            ? round($openingBalance + $net, 2)
            : round($balance, 2);

        return [
            'entries' => $entries,
            'summary' => [
                'income' => $income,
                'expense' => $expense,
                'net' => $net,
                'count' => $count,
                'current_balance' => round($balance, 2),
                'opening_balance' => round($openingBalance, 2),
                'closing_balance' => $closingBalance,
            ],
            'runningBalances' => $runningBalances,
            'filters' => $normalized,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(array $filters = []): string
    {
        $normalized = $this->normalizeFilters($filters);

        $query = CashEntry::query();

        if ($normalized['q'] !== '') {
            $search = $normalized['q'];
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('entry_no', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%");
            });
        }

        if ($normalized['type'] !== '') {
            $query->where('type', $normalized['type']);
        }

        if ($normalized['method'] !== '') {
            $query->where('method', $normalized['method']);
        }

        if ($normalized['date_from'] !== '') {
            $query->whereDate('entry_date', '>=', $normalized['date_from']);
        }

        if ($normalized['date_to'] !== '') {
            $query->whereDate('entry_date', '<=', $normalized['date_to']);
        }

        $allEntries = CashEntry::query()
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get(['id', 'type', 'amount']);

        $runningBalances = [];
        $balance = 0.0;

        foreach ($allEntries as $entry) {
            $balance = round($balance + $entry->signedAmount(), 2);
            $runningBalances[(int) $entry->id] = $balance;
        }

        $entries = $query->orderBy('entry_date')->orderBy('id')->get();

        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            return '';
        }

        fwrite($stream, "\xEF\xBB\xBF");

        fputcsv($stream, [
            'Tanggal',
            'No. Entri',
            'Jenis',
            'Kategori',
            'Keterangan',
            'Metode',
            'Bank',
            'Referensi',
            'Masuk',
            'Keluar',
            'Saldo Berjalan',
            'Catatan',
        ], ',', '"', '');

        foreach ($entries as $entry) {
            fputcsv($stream, [
                $entry->entry_date?->format('Y-m-d'),
                $entry->entry_no,
                $entry->typeLabel(),
                $entry->category ?? '',
                $entry->description,
                $entry->methodLabel(),
                $entry->bank_code ? $entry->bankLabel() : '',
                $entry->reference_no ?? '',
                $entry->isIn() ? number_format((float) $entry->amount, 2, '.', '') : '0.00',
                $entry->isIn() ? '0.00' : number_format((float) $entry->amount, 2, '.', ''),
                number_format($runningBalances[(int) $entry->id] ?? 0.0, 2, '.', ''),
                $entry->note ?? '',
            ], ',', '"', '');
        }

        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        return (string) $content;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{q: string, type: string, method: string, date_from: string, date_to: string}
     */
    private function normalizeFilters(array $filters): array
    {
        $type = (string) ($filters['type'] ?? '');
        $method = (string) ($filters['method'] ?? '');
        $dateFrom = $this->normalizeDate($filters['date_from'] ?? null);
        $dateTo = $this->normalizeDate($filters['date_to'] ?? null);

        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [
            'q' => trim((string) ($filters['q'] ?? '')),
            'type' => array_key_exists($type, CashEntry::TYPES) ? $type : '',
            'method' => array_key_exists($method, CashEntry::METHODS) ? $method : '',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
    }

    private function normalizeDate(mixed $value): string
    {
        $text = trim((string) ($value ?? ''));

        if ($text === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) !== 1) {
            return '';
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $text);

            return $date !== false && $date->format('Y-m-d') === $text ? $text : '';
        } catch (\Throwable) {
            return '';
        }
    }

    private function nextNumber(Carbon $date): string
    {
        $numbers = CashEntry::query()
            ->where('entry_no', 'like', $this->numberLikePattern($date))
            ->lockForUpdate()
            ->pluck('entry_no')
            ->all();

        return $this->formatNumber($this->highestSequence($numbers, $date) + 1, $date);
    }

    /**
     * @param  array<int, string|null>  $numbers
     */
    private function highestSequence(array $numbers, Carbon $date): int
    {
        $roman = self::ROMAN_MONTHS[(int) $date->month] ?? (string) $date->month;
        $pattern = '/^(\d+)\/KAS\/'.self::NUMBER_CODE.'\/'.preg_quote($roman, '/').'\/'.$date->year.'$/';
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

        return sprintf('%03d/KAS/%s/%s/%d', $sequence, self::NUMBER_CODE, $roman, $date->year);
    }

    private function numberLikePattern(Carbon $date): string
    {
        $roman = self::ROMAN_MONTHS[(int) $date->month] ?? (string) $date->month;

        return '%/KAS/'.self::NUMBER_CODE.'/'.$roman.'/'.$date->year;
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
