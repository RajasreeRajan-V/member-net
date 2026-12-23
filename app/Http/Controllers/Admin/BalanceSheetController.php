<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BalanceSheetPeriod;
use App\Models\BalanceSheetTransaction;
use App\Models\Unit;
use App\Services\BalanceSheetService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class BalanceSheetController extends Controller
{
    public function __construct(private BalanceSheetService $service)
    {
    }

    /**
     * Display the Unit-wise Balance Sheets directory with an option
     * to open the Overall Consolidated Balance Sheet.
     */
    public function index()
    {
        $this->service->syncExistingTransactions();
        $unitSummaries = $this->service->buildUnitSummaries();

        return view('admin.balance-sheet-units', [
            'unitSummaries' => $unitSummaries,
            'overallIncome' => (float) BalanceSheetTransaction::where('type', 'INCOME')->sum('amount'),
            'overallExpense' => (float) BalanceSheetTransaction::where('type', 'EXPENSE')->sum('amount'),
            'overallCount'  => BalanceSheetTransaction::count(),
        ]);
    }

    /**
     * Display the Overall Consolidated Balance Sheet (all units combined).
     */
    public function overall(Request $request)
    {
        return $this->renderBalanceSheet($request, null);
    }

    /**
     * Display a specific Unit's Balance Sheet.
     */
    public function unit(Request $request, Unit $unit)
    {
        return $this->renderBalanceSheet($request, $unit);
    }

    private function renderBalanceSheet(Request $request, ?Unit $unit)
    {
        $this->service->syncExistingTransactions();

        [$dateFrom, $dateTo, $period] = $this->resolveDateRange($request);
        $report = $this->service->buildReport($dateFrom, $dateTo, $period, $unit?->id);

        return view('admin.balance-sheet', array_merge($report, [
            'unit'               => $unit,
            'periods'            => BalanceSheetPeriod::latest('start_date')->get(),
            'incomeCategories'   => BalanceSheetTransaction::INCOME_CATEGORIES,
            'expenseCategories'  => BalanceSheetTransaction::EXPENSE_CATEGORIES,
            'transferCategories' => BalanceSheetTransaction::TRANSFER_CATEGORIES,
        ]));
    }

    /**
     * Manually trigger synchronization of existing application payments & expenses.
     */
    public function sync()
    {
        $result = $this->service->syncExistingTransactions();
        $count  = $result['imported'] ?? 0;

        $message = $count > 0
            ? "Synced {$count} new transaction(s) from application records."
            : 'All application payment and expense records are already up to date.';

        return back()->with('success', $message);
    }

    /**
     * Set or update the Opening Cash and Bank balances for a financial period.
     */
    public function storeOpeningBalance(Request $request)
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:150',
            'start_date'   => 'required|date',
            'end_date'     => 'required|date|after_or_equal:start_date',
            'opening_cash' => 'required|numeric|min:0|max:9999999999.99',
            'opening_bank' => 'required|numeric|min:0|max:9999999999.99',
            'notes'        => 'nullable|string|max:500',
        ]);

        $period = BalanceSheetPeriod::updateOrCreate(
            [
                'start_date' => $validated['start_date'],
                'end_date'   => $validated['end_date'],
            ],
            [
                'name'         => $validated['name'],
                'opening_cash' => $validated['opening_cash'],
                'opening_bank' => $validated['opening_bank'],
                'notes'        => $validated['notes'] ?? null,
                'created_by'   => auth()->id(),
            ]
        );

        return redirect()
            ->route('admin.balance-sheet', ['period_id' => $period->id])
            ->with('success', 'Opening balance saved for "' . $period->name . '".');
    }

    /**
     * Direct Transaction Entry: add manual Income, Expense, or Cash/Bank Transfer.
     */
    public function storeTransaction(Request $request)
    {
        $validated = $request->validate([
            'unit_id'            => 'nullable|exists:units,id',
            'transaction_date'   => 'required|date',
            'type'               => 'required|in:INCOME,EXPENSE,TRANSFER',
            'category'           => 'required|string|max:100',
            'description'        => 'required|string|max:255',
            'amount'             => 'required|numeric|min:0.01|max:9999999999.99',
            'book_type'          => 'required_unless:type,TRANSFER|nullable|in:CASH,BANK',
            'transfer_direction' => 'required_if:type,TRANSFER|nullable|in:CASH_TO_BANK,BANK_TO_CASH',
            'payment_method'     => 'nullable|string|max:50',
            'reference_number'   => 'nullable|string|max:150',
            'party_name'         => 'nullable|string|max:150',
            'notes'              => 'nullable|string|max:500',
        ]);

        $bookType = $validated['type'] === 'TRANSFER'
            ? ($validated['transfer_direction'] === 'CASH_TO_BANK' ? 'BANK' : 'CASH')
            : $validated['book_type'];

        $paymentMethod = $validated['payment_method']
            ?: ($bookType === 'CASH' ? 'CASH' : 'BANK_TRANSFER');

        BalanceSheetTransaction::create([
            'unit_id'            => $validated['unit_id'] ?? null,
            'transaction_date'   => $validated['transaction_date'],
            'type'               => $validated['type'],
            'category'           => $validated['category'],
            'description'        => $validated['description'],
            'amount'             => $validated['amount'],
            'book_type'          => $bookType,
            'transfer_direction' => $validated['type'] === 'TRANSFER' ? $validated['transfer_direction'] : null,
            'payment_method'     => strtoupper($paymentMethod),
            'reference_number'   => $validated['reference_number'] ?? null,
            'party_name'         => $validated['party_name'] ?? null,
            'is_app_payment'     => false,
            'is_manual'          => true,
            'source_type'        => null,
            'source_id'          => null,
            'created_by'         => auth()->id(),
            'notes'              => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Transaction added to Balance Sheet successfully.');
    }

    /**
     * Update a manually entered transaction.
     */
    public function updateTransaction(Request $request)
    {
        $validated = $request->validate([
            'id'                 => 'required|exists:balance_sheet_transactions,id',
            'transaction_date'   => 'required|date',
            'type'               => 'required|in:INCOME,EXPENSE,TRANSFER',
            'category'           => 'required|string|max:100',
            'description'        => 'required|string|max:255',
            'amount'             => 'required|numeric|min:0.01|max:9999999999.99',
            'book_type'          => 'required_unless:type,TRANSFER|nullable|in:CASH,BANK',
            'transfer_direction' => 'required_if:type,TRANSFER|nullable|in:CASH_TO_BANK,BANK_TO_CASH',
            'payment_method'     => 'nullable|string|max:50',
            'reference_number'   => 'nullable|string|max:150',
            'party_name'         => 'nullable|string|max:150',
            'notes'              => 'nullable|string|max:500',
        ]);

        $txn = BalanceSheetTransaction::findOrFail($validated['id']);

        if (!$txn->is_manual) {
            return back()->with('error', 'Auto-synced application transactions cannot be edited directly.');
        }

        $bookType = $validated['type'] === 'TRANSFER'
            ? ($validated['transfer_direction'] === 'CASH_TO_BANK' ? 'BANK' : 'CASH')
            : $validated['book_type'];

        $txn->update([
            'transaction_date'   => $validated['transaction_date'],
            'type'               => $validated['type'],
            'category'           => $validated['category'],
            'description'        => $validated['description'],
            'amount'             => $validated['amount'],
            'book_type'          => $bookType,
            'transfer_direction' => $validated['type'] === 'TRANSFER' ? $validated['transfer_direction'] : null,
            'payment_method'     => strtoupper($validated['payment_method'] ?: ($bookType === 'CASH' ? 'CASH' : 'BANK_TRANSFER')),
            'reference_number'   => $validated['reference_number'] ?? null,
            'party_name'         => $validated['party_name'] ?? null,
            'notes'              => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Transaction updated successfully.');
    }

    /**
     * Delete a manually entered transaction.
     */
    public function deleteTransaction(Request $request)
    {
        $request->validate(['id' => 'required|exists:balance_sheet_transactions,id']);
        $txn = BalanceSheetTransaction::findOrFail($request->id);

        if (!$txn->is_manual) {
            return back()->with('error', 'Auto-synced application transactions cannot be deleted.');
        }

        $txn->delete();

        return back()->with('success', 'Manual transaction deleted.');
    }

    /**
     * Export Balance Sheet & Transaction History as CSV for the selected date range.
     */
    public function exportCsv(Request $request)
    {
        $this->service->syncExistingTransactions();
        [$dateFrom, $dateTo, $period] = $this->resolveDateRange($request);
        $unit = $request->filled('unit_id') ? Unit::find($request->unit_id) : null;
        $report = $this->service->buildReport($dateFrom, $dateTo, $period, $unit?->id);

        $prefix = $unit ? 'balance-sheet-' . \Illuminate\Support\Str::slug($unit->name) : 'balance-sheet-overall';
        $rangeLabel = ($dateFrom ?: 'all') . '-to-' . ($dateTo ?: 'all');
        $filename = $prefix . '-' . $rangeLabel . '.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['Balance Sheet Report', $report['dateFrom'] . ' to ' . $report['dateTo']]);
            fputcsv($out, []);
            fputcsv($out, ['FINANCIAL SUMMARY', 'Amount (INR)']);
            fputcsv($out, ['Opening Cash Balance', number_format($report['openingCash'], 2, '.', '')]);
            fputcsv($out, ['Opening Bank Balance', number_format($report['openingBank'], 2, '.', '')]);
            fputcsv($out, ['Total Opening Balance', number_format($report['totalOpening'], 2, '.', '')]);
            fputcsv($out, ['Total Income', number_format($report['totalIncome'], 2, '.', '')]);
            fputcsv($out, ['Total Expenses', number_format($report['totalExpenses'], 2, '.', '')]);
            fputcsv($out, [$report['isProfit'] ? 'Net Profit' : 'Net Loss', number_format(abs($report['netProfitLoss']), 2, '.', '')]);
            fputcsv($out, ['Closing Cash Balance', number_format($report['closingCash'], 2, '.', '')]);
            fputcsv($out, ['Closing Bank Balance', number_format($report['closingBank'], 2, '.', '')]);
            fputcsv($out, ['Total Closing Balance', number_format($report['totalClosing'], 2, '.', '')]);
            fputcsv($out, []);

            fputcsv($out, ['INCOME BREAKDOWN', 'Transactions', 'Total (INR)']);
            foreach ($report['incomeByCategory'] as $row) {
                fputcsv($out, [$row['category'], $row['count'], number_format($row['total'], 2, '.', '')]);
            }
            fputcsv($out, []);

            fputcsv($out, ['EXPENSE BREAKDOWN', 'Transactions', 'Total (INR)']);
            foreach ($report['expenseByCategory'] as $row) {
                fputcsv($out, [$row['category'], $row['count'], number_format($row['total'], 2, '.', '')]);
            }
            fputcsv($out, []);

            fputcsv($out, ['TRANSACTION HISTORY']);
            fputcsv($out, ['Date', 'Type', 'Category', 'Description', 'Party', 'Book', 'Method', 'Reference', 'Source', 'Amount (INR)']);
            foreach ($report['transactions'] as $txn) {
                fputcsv($out, [
                    $txn->transaction_date?->format('Y-m-d'),
                    $txn->type,
                    $txn->category,
                    $txn->description,
                    $txn->party_name ?? '—',
                    $txn->book_type,
                    $txn->payment_method ?? '—',
                    $txn->reference_number ?? '—',
                    $txn->is_manual ? 'Manual' : ($txn->is_app_payment ? 'Mobile App' : 'System'),
                    number_format((float) $txn->amount, 2, '.', ''),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export Balance Sheet Report as PDF for the selected date range.
     */
    public function exportPdf(Request $request)
    {
        $this->service->syncExistingTransactions();
        [$dateFrom, $dateTo, $period] = $this->resolveDateRange($request);
        $unit = $request->filled('unit_id') ? Unit::find($request->unit_id) : null;
        $report = $this->service->buildReport($dateFrom, $dateTo, $period, $unit?->id);

        $pdf = Pdf::loadView('admin.balance-sheet-pdf', array_merge($report, ['unit' => $unit]))
            ->setPaper('a4', 'portrait');

        $prefix = $unit ? 'balance-sheet-' . \Illuminate\Support\Str::slug($unit->name) : 'balance-sheet-overall';
        $rangeLabel = ($dateFrom ?: 'all') . '-to-' . ($dateTo ?: 'all');
        return $pdf->download($prefix . '-' . $rangeLabel . '.pdf');
    }

    /**
     * Resolve date range and optional BalanceSheetPeriod from request.
     */
    private function resolveDateRange(Request $request): array
    {
        $period = null;

        if ($request->filled('period_id')) {
            $period = BalanceSheetPeriod::find($request->period_id);
        }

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
