<?php

namespace App\Http\Controllers\Admin;

use App\Exports\FinancialReportExport;
use App\Http\Controllers\Controller;
use App\Services\FinancialReportService;
use App\Services\SettingService;
use App\Support\ReportPeriod;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function __construct(private FinancialReportService $reports) {}

    public function index(Request $request): View
    {
        $period = $this->period($request);

        return view('admin.reports.index', $this->reports->build($period));
    }

    public function pdf(Request $request, SettingService $settings): Response
    {
        $period = $this->period($request);

        return Pdf::loadView('pdf.financial-report', [
            ...$this->reports->build($period),
            'settings' => $settings->all(),
        ])->setPaper('a4')->download("laporan-keuangan-{$period->slug()}.pdf");
    }

    public function excel(Request $request): BinaryFileResponse
    {
        $period = $this->period($request);

        return Excel::download(
            new FinancialReportExport($this->reports->build($period)),
            "laporan-keuangan-{$period->slug()}.xlsx",
        );
    }

    private function period(Request $request): ReportPeriod
    {
        return ReportPeriod::fromRequest(
            $request->query('periode'),
            $request->query('bulan'),
            $request->query('tahun'),
        );
    }
}
