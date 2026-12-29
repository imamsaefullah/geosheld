<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Payment;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function index(Request $request): View
    {
        $overview = $this->reportService->overview($request->user());
        $access = $overview['access'];

        abort_unless(
            $access['stock'] || $access['movements'] || $access['invoices'] || $access['finance'],
            403,
            'Anda tidak memiliki akses ke menu laporan. Hubungi superadmin untuk mengatur hak akses.'
        );

        return view('reports.index', compact('overview', 'access'));
    }

    public function stock(Request $request): View
    {
        $includeMovements = $request->user()->canAccessFeature('movements.view');
        $filters = $this->filters($request, ['q', 'status', 'sort', 'date_from', 'date_to']);
        $report = $this->reportService->stockReport($filters, $includeMovements);

        return view('reports.stock', compact('report', 'includeMovements'));
    }

    public function stockExport(Request $request): Response
    {
        $includeMovements = $request->user()->canAccessFeature('movements.view');
        $filters = $this->filters($request, ['q', 'status', 'sort', 'date_from', 'date_to']);
        $content = $this->reportService->stockCsv($filters, $includeMovements);

        return $this->csvResponse($content, 'laporan-stok-'.now()->format('Ymd').'.csv');
    }

    public function movements(Request $request): View
    {
        $filters = $this->filters($request, ['q', 'item_id', 'type', 'source', 'date_from', 'date_to']);
        $report = $this->reportService->movementReport($filters);
        $items = Item::withTrashed()->orderBy('name')->get(['id', 'sku', 'name', 'unit']);

        return view('reports.movements', compact('report', 'items'));
    }

    public function movementsExport(Request $request): Response
    {
        $filters = $this->filters($request, ['q', 'item_id', 'type', 'source', 'date_from', 'date_to']);
        $content = $this->reportService->movementCsv($filters);

        return $this->csvResponse($content, 'laporan-mutasi-stok-'.now()->format('Ymd').'.csv');
    }

    public function invoices(Request $request): View
    {
        $filters = $this->filters($request, ['q', 'type', 'status', 'date_from', 'date_to']);
        $report = $this->reportService->invoiceReport($filters);

        return view('reports.invoices', compact('report'));
    }

    public function invoicesExport(Request $request): Response
    {
        $filters = $this->filters($request, ['q', 'type', 'status', 'date_from', 'date_to']);
        $content = $this->reportService->invoiceCsv($filters);

        return $this->csvResponse($content, 'laporan-invoice-pi-'.now()->format('Ymd').'.csv');
    }

    public function receivables(Request $request): View
    {
        $filters = $this->filters($request, ['q', 'type', 'aging']);
        $report = $this->reportService->receivablesReport($filters);

        return view('reports.receivables', compact('report'));
    }

    public function receivablesExport(Request $request): Response
    {
        $filters = $this->filters($request, ['q', 'type', 'aging']);
        $content = $this->reportService->receivablesCsv($filters);

        return $this->csvResponse($content, 'laporan-piutang-'.now()->format('Ymd').'.csv');
    }

    public function payments(Request $request): View
    {
        $filters = $this->filters($request, ['q', 'bank', 'method', 'status', 'date_from', 'date_to']);
        $report = $this->reportService->paymentReport($filters);

        return view('reports.payments', [
            'report' => $report,
            'banks' => Payment::BANKS,
            'methods' => Payment::METHODS,
        ]);
    }

    public function paymentsExport(Request $request): Response
    {
        $filters = $this->filters($request, ['q', 'bank', 'method', 'status', 'date_from', 'date_to']);
        $content = $this->reportService->paymentCsv($filters);

        return $this->csvResponse($content, 'laporan-pembayaran-'.now()->format('Ymd').'.csv');
    }

    public function cash(Request $request): View
    {
        $filters = $this->filters($request, ['q', 'type', 'method', 'date_from', 'date_to']);
        $report = $this->reportService->cashReport($filters);

        return view('reports.cash', compact('report'));
    }

    public function cashExport(Request $request): Response
    {
        $filters = $this->filters($request, ['q', 'type', 'method', 'date_from', 'date_to']);
        $content = $this->reportService->cashCsv($filters);

        return $this->csvResponse($content, 'laporan-buku-kas-'.now()->format('Ymd').'.csv');
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<string, string>
     */
    private function filters(Request $request, array $keys): array
    {
        $filters = [];

        foreach ($keys as $key) {
            $filters[$key] = trim((string) $request->query($key, ''));
        }

        return $filters;
    }

    private function csvResponse(string $content, string $filename): Response
    {
        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
