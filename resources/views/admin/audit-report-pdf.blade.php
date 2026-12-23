<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Financial Audit Report</title>
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 20px; }
    h1 { font-size: 18px; margin: 0 0 4px; color: #0f172a; }
    .sub { color: #64748b; margin-bottom: 14px; font-size: 10px; }
    h2 { font-size: 13px; margin: 16px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #cbd5e1; color: #0f172a; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
    th { background: #f1f5f9; font-weight: bold; font-size: 10px; }
    .right { text-align: right; }
    .green { color: #059669; font-weight: bold; }
    .red { color: #dc2626; font-weight: bold; }
    .amber { color: #d97706; font-weight: bold; }
    .total-row { background: #f8fafc; font-weight: bold; }
    .sign-grid { width: 100%; margin-top: 28px; border: none; }
    .sign-grid td { border: none; width: 33.33%; text-align: center; padding-top: 32px; }
    .sign-line { border-top: 1px solid #64748b; width: 80%; margin: 0 auto 4px; }
  </style>
</head>
<body>
  <h1>Financial Audit Report {{ $unit ? '— ' . $unit->name : '(Overall Consolidated)' }}</h1>
  <div class="sub">
    Scope: {{ $unit ? ($unit->name . ' (' . $unit->formatted_id . ')') : 'All Units Combined' }}
    &nbsp;|&nbsp;
    Period:
    @if($dateFrom || $dateTo)
      {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('d M Y') : 'Start' }} to {{ $dateTo ? \Carbon\Carbon::parse($dateTo)->format('d M Y') : 'Present' }}
    @else
      All Time
    @endif
    &nbsp;|&nbsp; Generated: {{ now()->format('d M Y H:i') }}
  </div>

  <h2>1. Audit Verification &amp; Compliance Checks</h2>
  <table>
    <thead>
      <tr>
        <th style="width:28%;">Criterion</th>
        <th style="width:12%;">Status</th>
        <th>Finding</th>
      </tr>
    </thead>
    <tbody>
      @foreach($auditChecks as $chk)
        <tr>
          <td>{{ $chk['title'] }}</td>
          <td class="{{ $chk['status'] === 'PASS' ? 'green' : ($chk['status'] === 'WARN' ? 'amber' : 'red') }}">{{ $chk['status'] }}</td>
          <td>{{ $chk['detail'] }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <h2>2. Cash &amp; Bank Reconciliation Statement</h2>
  <table>
    <thead>
      <tr>
        <th>Book</th>
        <th class="right">Opening (INR)</th>
        <th class="right">Inflow (INR)</th>
        <th class="right">Outflow (INR)</th>
        <th class="right">Closing (INR)</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>Cash Book</td>
        <td class="right">{{ number_format($openingCash, 2) }}</td>
        <td class="right green">{{ number_format($cashReceipts, 2) }}</td>
        <td class="right red">{{ number_format($cashPayments, 2) }}</td>
        <td class="right">{{ number_format($closingCash, 2) }}</td>
      </tr>
      <tr>
        <td>Bank Book</td>
        <td class="right">{{ number_format($openingBank, 2) }}</td>
        <td class="right green">{{ number_format($bankDeposits, 2) }}</td>
        <td class="right red">{{ number_format($bankWithdrawals, 2) }}</td>
        <td class="right">{{ number_format($closingBank, 2) }}</td>
      </tr>
      <tr class="total-row">
        <td>Combined Total</td>
        <td class="right">{{ number_format($totalOpening, 2) }}</td>
        <td class="right green">{{ number_format($cashReceipts + $bankDeposits, 2) }}</td>
        <td class="right red">{{ number_format($cashPayments + $bankWithdrawals, 2) }}</td>
        <td class="right">{{ number_format($totalClosing, 2) }}</td>
      </tr>
    </tbody>
  </table>

  <h2>3. Schedule A — Income Breakdown</h2>
  <table>
    <thead>
      <tr><th>Category</th><th class="right">Transactions</th><th class="right">Amount (INR)</th></tr>
    </thead>
    <tbody>
      @forelse($incomeByCategory as $row)
        <tr>
          <td>{{ $row['category'] }}</td>
          <td class="right">{{ $row['count'] }}</td>
          <td class="right">{{ number_format($row['total'], 2) }}</td>
        </tr>
      @empty
        <tr><td colspan="3">No income recorded.</td></tr>
      @endforelse
      <tr class="total-row">
        <td>Total Audited Income</td>
        <td class="right">{{ $incomeTxns->count() }}</td>
        <td class="right green">{{ number_format($totalIncome, 2) }}</td>
      </tr>
    </tbody>
  </table>

  <h2>4. Schedule B — Expense Breakdown &amp; Net Position</h2>
  <table>
    <thead>
      <tr><th>Category</th><th class="right">Entries</th><th class="right">Amount (INR)</th></tr>
    </thead>
    <tbody>
      @forelse($expenseByCategory as $row)
        <tr>
          <td>{{ $row['category'] }}</td>
          <td class="right">{{ $row['count'] }}</td>
          <td class="right">{{ number_format($row['total'], 2) }}</td>
        </tr>
      @empty
        <tr><td colspan="3">No expenses recorded.</td></tr>
      @endforelse
      <tr class="total-row">
        <td>Total Audited Expenses</td>
        <td class="right">{{ $expenseTxns->count() }}</td>
        <td class="right red">{{ number_format($totalExpenses, 2) }}</td>
      </tr>
      <tr class="total-row">
        <td>{{ $isProfit ? 'Net Surplus (Profit)' : 'Net Deficit (Loss)' }}</td>
        <td class="right">P&amp;L</td>
        <td class="right {{ $isProfit ? 'green' : 'red' }}">{{ $isProfit ? '+' : '-' }}{{ number_format(abs($netProfitLoss), 2) }}</td>
      </tr>
    </tbody>
  </table>

  <table class="sign-grid">
    <tr>
      <td><div class="sign-line"></div><strong>Prepared By / Treasurer</strong></td>
      <td><div class="sign-line"></div><strong>President / Secretary</strong></td>
      <td><div class="sign-line"></div><strong>Verified By (Auditor)</strong></td>
    </tr>
  </table>
</body>
</html>
