<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCashEntryRequest;
use App\Http\Requests\UpdateCashEntryRequest;
use App\Models\CashEntry;
use App\Services\CashEntryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CashEntryController extends Controller
{
    public function __construct(private readonly CashEntryService $cashEntryService) {}

    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'type' => trim((string) $request->query('type', '')),
            'method' => trim((string) $request->query('method', '')),
            'date_from' => trim((string) $request->query('date_from', '')),
            'date_to' => trim((string) $request->query('date_to', '')),
        ];

        $report = $this->cashEntryService->report($filters);

        return view('cash-entries.index', [
            'entries' => $report['entries'],
            'summary' => $report['summary'],
            'runningBalances' => $report['runningBalances'],
            'filters' => $report['filters'],
            'types' => CashEntry::TYPES,
            'methods' => CashEntry::METHODS,
            'banks' => CashEntry::BANKS,
        ]);
    }

    public function create(Request $request): View
    {
        $prefillType = $request->query('type') === CashEntry::TYPE_OUT
            ? CashEntry::TYPE_OUT
            : CashEntry::TYPE_IN;

        $nextEntryNo = $this->cashEntryService->previewNextNumber(now());

        return view('cash-entries.create', compact('prefillType', 'nextEntryNo'));
    }

    public function store(StoreCashEntryRequest $request): RedirectResponse
    {
        $entry = $this->cashEntryService->create($request->validated());

        return redirect()
            ->route('cash-entries.index')
            ->with('success', "Entri kas {$entry->entry_no} ({$entry->typeLabel()}) berhasil dicatat.");
    }

    public function edit(CashEntry $cashEntry): View
    {
        return view('cash-entries.edit', [
            'entry' => $cashEntry,
            'nextEntryNo' => $cashEntry->entry_no,
        ]);
    }

    public function update(UpdateCashEntryRequest $request, CashEntry $cashEntry): RedirectResponse
    {
        $entry = $this->cashEntryService->update($cashEntry, $request->validated());

        return redirect()
            ->route('cash-entries.index')
            ->with('success', "Entri kas {$entry->entry_no} berhasil diperbarui.");
    }

    public function destroy(CashEntry $cashEntry): RedirectResponse
    {
        $entryNo = $cashEntry->entry_no;
        $this->cashEntryService->delete($cashEntry);

        return redirect()
            ->route('cash-entries.index')
            ->with('success', "Entri kas {$entryNo} berhasil dihapus.");
    }

    public function export(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'type' => trim((string) $request->query('type', '')),
            'method' => trim((string) $request->query('method', '')),
            'date_from' => trim((string) $request->query('date_from', '')),
            'date_to' => trim((string) $request->query('date_to', '')),
        ];

        $content = $this->cashEntryService->exportCsv($filters);
        $filename = 'buku-kas-'.now()->format('Ymd').'.csv';

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
