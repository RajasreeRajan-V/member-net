<?php

namespace App\Services;

use App\Models\BalanceSheetPeriod;
use App\Models\Expense;
use App\Models\Unit;
use Illuminate\Support\Collection;

class AuditReportService
{
    public function __construct(private BalanceSheetService $balanceSheetService)
    {
    }

    /**
     * Build a complete Audit Report for the given date range and optional unit.
     */
    public function buildAuditReport(?string $dateFrom, ?string $dateTo, ?BalanceSheetPeriod $period = null, ?int $unitId = null): array
    {
        $this->balanceSheetService->syncExistingTransactions();
        $report = $this->balanceSheetService->buildReport($dateFrom, $dateTo, $period, $unitId);

        $transactions = $report['transactions'];

        // Source-type breakdown (Mobile App vs System vs Manual)
        $sourceBreakdown = [
            'mobile_app' => [
                'label'  => 'Mobile App Payments',
                'count'  => $transactions->where('is_app_payment', true)->count(),
                'amount' => (float) $transactions->where('is_app_payment', true)->sum('amount'),
            ],
            'system' => [
                'label'  => 'System Recorded (Fees / Expenses)',
                'count'  => $transactions->where('is_app_payment', false)->where('is_manual', false)->count(),
                'amount' => (float) $transactions->where('is_app_payment', false)->where('is_manual', false)->sum('amount'),
            ],
            'manual' => [
                'label'  => 'Direct Manual Entries',
                'count'  => $transactions->where('is_manual', true)->count(),
                'amount' => (float) $transactions->where('is_manual', true)->sum('amount'),
            ],
        ];

        // Payment method breakdown
        $methodBreakdown = $transactions->groupBy(fn ($t) => strtoupper($t->payment_method ?: ($t->book_type === 'CASH' ? 'CASH' : 'BANK_TRANSFER')))
            ->map(function (Collection $items, string $method) {
                return [
                    'method'  => $method,
                    'count'   => $items->count(),
                    'inflow'  => (float) $items->where('type', 'INCOME')->sum('amount'),
                    'outflow' => (float) $items->where('type', 'EXPENSE')->sum('amount'),
                ];
            })
            ->sortByDesc('count')
            ->values();

        // Pending / unapproved expenses (audit liability check)
        $pendingExpensesQuery = Expense::where('status', 'PENDING')
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->when($dateFrom, fn ($q) => $q->whereDate('expense_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('expense_date', '<=', $dateTo));

        $pendingExpensesCount  = $pendingExpensesQuery->count();
        $pendingExpensesAmount = (float) $pendingExpensesQuery->sum('amount');

        $auditChecks = $this->runAuditChecks($report, $pendingExpensesCount, $pendingExpensesAmount);
        $passedCount = collect($auditChecks)->where('status', 'PASS')->count();
        $warnCount   = collect($auditChecks)->where('status', 'WARN')->count();
        $failCount   = collect($auditChecks)->where('status', 'FAIL')->count();

        $unitSummaries = $unitId ? collect() : $this->balanceSheetService->buildUnitSummaries();

        return array_merge($report, [
            'sourceBreakdown'       => $sourceBreakdown,
            'methodBreakdown'       => $methodBreakdown,
            'pendingExpensesCount'  => $pendingExpensesCount,
            'pendingExpensesAmount' => $pendingExpensesAmount,
            'auditChecks'           => $auditChecks,
            'auditSummaryCounts'    => [
                'pass' => $passedCount,
                'warn' => $warnCount,
                'fail' => $failCount,
            ],
            'unitSummaries' => $unitSummaries,
        ]);
    }

    /**
     * Run automated financial & compliance verification checks.
     */
    private function runAuditChecks(array $report, int $pendingExpensesCount, float $pendingExpensesAmount): array
    {
        $checks = [];

        // 1. Cash Book Reconciliation
        $expectedCash = round($report['openingCash'] + $report['cashReceipts'] - $report['cashPayments'], 2);
        $actualCash   = round($report['closingCash'], 2);
        $cashMatched  = abs($expectedCash - $actualCash) < 0.01;

        $checks[] = [
            'title'   => 'Cash Book Reconciliation',
            'status'  => $cashMatched ? ($actualCash < 0 ? 'WARN' : 'PASS') : 'FAIL',
            'detail'  => $cashMatched
                ? ($actualCash < 0
                    ? 'Math reconciled, but Closing Cash is negative (₹' . number_format($actualCash, 2) . '). Verify opening cash balance.'
                    : 'Opening Cash + Receipts − Payments matches Closing Cash (₹' . number_format($actualCash, 2) . ').')
                : 'Mismatch: expected ₹' . number_format($expectedCash, 2) . ', got ₹' . number_format($actualCash, 2) . '.',
        ];

        // 2. Bank Book Reconciliation
        $expectedBank = round($report['openingBank'] + $report['bankDeposits'] - $report['bankWithdrawals'], 2);
        $actualBank   = round($report['closingBank'], 2);
        $bankMatched  = abs($expectedBank - $actualBank) < 0.01;

        $checks[] = [
            'title'   => 'Bank Book Reconciliation',
            'status'  => $bankMatched ? ($actualBank < 0 ? 'WARN' : 'PASS') : 'FAIL',
            'detail'  => $bankMatched
                ? ($actualBank < 0
                    ? 'Math reconciled, but Closing Bank is negative (₹' . number_format($actualBank, 2) . '). Verify opening bank balance.'
                    : 'Opening Bank + Deposits − Withdrawals matches Closing Bank (₹' . number_format($actualBank, 2) . ').')
                : 'Mismatch: expected ₹' . number_format($expectedBank, 2) . ', got ₹' . number_format($actualBank, 2) . '.',
        ];

        // 3. Net Worth / P&L Reconciliation
        $balanceDelta = round($report['totalClosing'] - $report['totalOpening'], 2);
        $netPl        = round($report['netProfitLoss'], 2);
        $plMatched    = abs($balanceDelta - $netPl) < 0.01;

        $checks[] = [
            'title'   => 'Net Worth & P&L Cross-Check',
            'status'  => $plMatched ? 'PASS' : 'FAIL',
            'detail'  => $plMatched
                ? 'Closing − Opening Balance (₹' . number_format($balanceDelta, 2) . ') equals Net Profit/Loss.'
                : 'Discrepancy between balance change (₹' . number_format($balanceDelta, 2) . ') and Net P&L (₹' . number_format($netPl, 2) . ').',
        ];

        // 4. Category Sum Verification
        $catIncomeSum  = round((float) $report['incomeByCategory']->sum('total'), 2);
        $catExpenseSum = round((float) $report['expenseByCategory']->sum('total'), 2);
        $catsMatch     = abs($catIncomeSum - round($report['totalIncome'], 2)) < 0.01
            && abs($catExpenseSum - round($report['totalExpenses'], 2)) < 0.01;

        $checks[] = [
            'title'   => 'Income & Expense Schedule Integrity',
            'status'  => $catsMatch ? 'PASS' : 'FAIL',
            'detail'  => $catsMatch
                ? 'All category sub-totals reconcile exactly with Total Income and Total Expenses.'
                : 'Category breakdown totals do not match overall Income/Expense totals.',
        ];

        // 5. Manual Entry Reference Traceability
        $unreferencedManual = $report['transactions']
            ->where('is_manual', true)
            ->filter(fn ($t) => trim((string) $t->reference_number) === '')
            ->count();

        $checks[] = [
            'title'   => 'Manual Voucher Reference Check',
            'status'  => $unreferencedManual > 0 ? 'WARN' : 'PASS',
            'detail'  => $unreferencedManual > 0
                ? "{$unreferencedManual} manual transaction(s) have no receipt/reference number."
                : 'All manual transactions have a reference or receipt number.',
        ];

        // 6. Pending Expense Liabilities
        $checks[] = [
            'title'   => 'Pending Expense Liabilities',
            'status'  => $pendingExpensesCount > 0 ? 'WARN' : 'PASS',
            'detail'  => $pendingExpensesCount > 0
                ? "{$pendingExpensesCount} pending expense(s) totaling ₹" . number_format($pendingExpensesAmount, 2) . ' are not yet marked PAID.'
                : 'No pending unpaid expenses in this scope.',
        ];

        // 7. Operating Surplus / Deficit Status
        $checks[] = [
            'title'   => 'Operating Position (Surplus / Deficit)',
            'status'  => $report['isProfit'] ? 'PASS' : 'WARN',
            'detail'  => $report['isProfit']
                ? 'Operating in Surplus (+₹' . number_format(abs($report['netProfitLoss']), 2) . ').'
                : 'Operating at a Net Loss (−₹' . number_format(abs($report['netProfitLoss']), 2) . ').',
        ];

        return $checks;
    }
}
