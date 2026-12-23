<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BalanceSheetPeriod;
use App\Models\Unit;
use App\Services\AuditReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditReportController extends Controller
{
    public function __construct(private AuditReportService $auditService)
    {
    }

    /**
     * Display the Overall Consolidated Audit Report (or filtered by unit_id query).
     */
    public function index(Request $request)
    {
        $unit = $request->filled('unit_id') ? Unit::with('district')->find($request->unit_id) : null;

        return $this->renderReport($request, $unit);
    }

    /**
     * Display a specific Unit's Audit Report.
     */
    public function unit(Request $request, Unit $unit)
    {
        $unit->load('district');

        return $this->renderReport($request, $unit);
    }

    private function renderReport(Request $request, ?Unit $unit)
    {
        [$dateFrom, $dateTo, $period] = $this->resolveDateRange($request);
        $report = $this->auditService->buildAuditReport($dateFrom, $dateTo, $period, $unit?->id);

        return view('admin.audit-report', array_merge($report, [
            'unit'  => $unit,
            'units' => Unit::with('district')->orderBy('name')->get(),
        ]));
    }

    /**
     * Export the Audit Report as a formal PDF with sign-off block.
     */
    public function exportPdf(Request $request)
    {
        [$dateFrom, $dateTo, $period] = $this->resolveDateRange($request);
        $unit = $request->filled('unit_id') ? Unit::with('district')->find($request->unit_id) : null;
        $report = $this->auditService->buildAuditReport($dateFrom, $dateTo, $period, $unit?->id);

        $pdf = Pdf::loadView('admin.audit-report-pdf', array_merge($report, ['unit' => $unit]))
            ->setPaper('a4', 'portrait');

        $prefix = $unit ? 'audit-report-' . Str::slug($unit->name) : 'audit-report-overall';
        $rangeLabel = ($dateFrom ?: 'all') . '-to-' . ($dateTo ?: 'all');

        return $pdf->download($prefix . '-' . $rangeLabel . '.pdf');
    }

    /**
     * Export the Audit Report summary & findings as CSV.
     */
    public function exportCsv(Request $request)
    {
        [$dateFrom, $dateTo, $period] = $this->resolveDateRange($request);
        $unit = $request->filled('unit_id') ? Unit::with('district')->find($request->unit_id) : null;
        $report = $this->auditService->buildAuditReport($dateFrom, $dateTo, $period, $unit?->id);

        $prefix = $unit ? 'audit-report-' . Str::slug($unit->name) : 'audit-report-overall';
        $rangeLabel = ($dateFrom ?: 'all') . '-to-' . ($dateTo ?: 'all');
        $filename = $prefix . '-' . $rangeLabel . '.csv';

        return response()->streamDownload(function () use ($report, $unit) {
            $out = fopen('php://output', 'w');

            $scope = $unit ? ($unit->name . ' (' . $unit->formatted_id . ')') : 'Overall Consolidated (All Units)';
            $periodText = ($report['dateFrom'] || $report['dateTo'])
                ? (($report['dateFrom'] ?: 'Start') . ' to ' . ($report['dateTo'] ?: 'Present'))
                : 'All Time';

            fputcsv($out, ['Audit Report', $scope]);
            fputcsv($out, ['Period', $periodText]);
            fputcsv($out, ['Generated At', now()->format('Y-m-d H:i')]);
            fputcsv($out, []);

            fputcsv($out, ['AUDIT VERIFICATION CHECKS', 'Status', 'Details']);
            foreach ($report['auditChecks'] as $check) {
                fputcsv($out, [$check['title'], $check['status'], $check['detail']]);
            }
            fputcsv($out, []);

            fputcsv($out, ['RECONCILIATION SUMMARY', 'Amount (INR)']);
            fputcsv($out, ['Opening Cash', number_format($report['openingCash'], 2, '.', '')]);
            fputcsv($out, ['Opening Bank', number_format($report['openingBank'], 2, '.', '')]);
            fputcsv($out, ['Total Income', number_format($report['totalIncome'], 2, '.', '')]);
            fputcsv($out, ['Total Expenses', number_format($report['totalExpenses'], 2, '.', '')]);
            fputcsv($out, [$report['isProfit'] ? 'Net Surplus (Profit)' : 'Net Deficit (Loss)', number_format(abs($report['netProfitLoss']), 2, '.', '')]);
            fputcsv($out, ['Closing Cash', number_format($report['closingCash'], 2, '.', '')]);
            fputcsv($out, ['Closing Bank', number_format($report['closingBank'], 2, '.', '')]);
            fputcsv($out, ['Total Closing Balance', number_format($report['totalClosing'], 2, '.', '')]);
            fputcsv($out, []);

            fputcsv($out, ['INCOME SCHEDULE', 'Transactions', 'Total (INR)']);
            foreach ($report['incomeByCategory'] as $row) {
                fputcsv($out, [$row['category'], $row['count'], number_format($row['total'], 2, '.', '')]);
            }
            fputcsv($out, []);

            fputcsv($out, ['EXPENSE SCHEDULE', 'Entries', 'Total (INR)']);
            foreach ($report['expenseByCategory'] as $row) {
                fputcsv($out, [$row['category'], $row['count'], number_format($row['total'], 2, '.', '')]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveDateRange(Request $request): array
    {
        $period = $request->filled('period_id')
            ? BalanceSheetPeriod::find($request->period_id)
            : null;

        if ($period) {
            $dateFrom = $period->start_date->toDateString();
            $dateTo   = $period->end_date->toDateString();
        } else {
            $dateFrom = $request->input('date_from') ?: null;
            $dateTo   = $request->input('date_to') ?: null;

            if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
                [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
            }
        }

        return [$dateFrom, $dateTo, $period];
    }
}
