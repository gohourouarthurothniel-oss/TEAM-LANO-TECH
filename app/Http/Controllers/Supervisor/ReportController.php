<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Services\DistrictReportService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse as SymfonyStreamedResponse;

class ReportController extends Controller
{
    public function print(DistrictReportService $service): View
    {
        return view('supervisor.report-print', $service->summary());
    }

    public function csv(DistrictReportService $service): SymfonyStreamedResponse
    {
        $report = $service->csv();

        return response()->streamDownload(function () use ($report) {
            $output = fopen('php://output', 'w');

            // BOM UTF-8 pour une ouverture correcte dans Excel.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $report['headers'], ';');

            foreach ($report['rows'] as $row) {
                fputcsv($output, $row, ';');
            }

            fclose($output);
        }, $report['filename'], [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}
