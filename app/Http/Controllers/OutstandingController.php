<?php

namespace App\Http\Controllers;

use App\Services\OutstandingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class OutstandingController extends Controller
{
    public function __construct(private readonly OutstandingService $outstandingService) {}

    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'type' => trim((string) $request->query('type', '')),
            'aging' => trim((string) $request->query('aging', '')),
        ];

        $report = $this->outstandingService->report($filters);
        $agingBuckets = OutstandingService::AGING_BUCKETS;

        return view('payments.outstanding', compact('report', 'agingBuckets'));
    }

    public function export(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'type' => trim((string) $request->query('type', '')),
            'aging' => trim((string) $request->query('aging', '')),
        ];

        $content = $this->outstandingService->exportCsv($filters);
        $filename = 'laporan-outstanding-piutang-'.now()->format('Ymd').'.csv';

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
