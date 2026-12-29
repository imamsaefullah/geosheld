<?php

namespace App\Http\Controllers;

use App\Services\PaymentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PaymentImportController extends Controller
{
    public function __construct(private readonly PaymentImportService $importService) {}

    public function create(): View
    {
        $templateHeaders = PaymentImportService::TEMPLATE_HEADERS;
        $sampleRows = $this->importService->sampleRows();

        return view('payments.import', compact('templateHeaders', 'sampleRows'));
    }

    public function template(): Response
    {
        return response($this->importService->templateContent(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-import-mutasi-pembayaran.csv"',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'extensions:csv,txt', 'max:5120'],
        ], [
            'file.required' => 'Pilih file CSV mutasi bank terlebih dahulu.',
            'file.file' => 'File upload tidak valid.',
            'file.extensions' => 'File harus berformat CSV (.csv) atau teks (.txt).',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $result = $this->importService->import($validated['file']);

        $message = "Import selesai: {$result['imported']} pembayaran berhasil disimpan";

        if ($result['skipped'] > 0) {
            $message .= ", {$result['skipped']} baris mutasi keluar dilewati";
        }

        if ($result['failed'] > 0) {
            $message .= ", {$result['failed']} baris gagal";
        }

        $message .= '.';

        return redirect()
            ->route('payments.import')
            ->with('success', $message)
            ->with('import_result', $result);
    }
}
