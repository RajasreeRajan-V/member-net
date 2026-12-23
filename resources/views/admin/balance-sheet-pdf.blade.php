<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Balance Sheet Report ({{ $dateFrom ?: 'All Time' }} to {{ $dateTo ?: 'Present' }})</title>
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 20px; }
    h1 { font-size: 18px; margin: 0 0 4px; color: #0f172a; }
    .sub { color: #64748b; margin-bottom: 16px; font-size: 10px; }
    h2 { font-size: 13px; margin: 16px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #cbd5e1; color: #0f172a; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
    th { background: #f1f5f9; font-weight: bold; font-size: 10px; }
    .right { text-align: right; }
    .green { color: #059669; font-weight: bold; }
    .red { color: #dc2626; font-weight: bold; }
    .total-row { background: #f8fafc; font-weight: bold; }
  </style>
</head>
<body>
  <h1>Balance Sheet &amp; Financial Report {{ isset($unit) && $unit ? '— ' . $unit->name : '(Overall Consolidated)' }}</h1>
  <div class="sub">
    Period:
    @if($dateFrom || $dateTo)
      {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('d M Y') : 'Start' }} to {{ $dateTo ? \Carbon\Carbon::parse($dateTo)->format('d M Y') : 'Present' }}
    @else
      All Time
    @endif
    @if($period) ({{ $period->name }}) @endif
    &nbsp;|&nbsp; Generated: {{ now()->format('d M Y H:i') }}
  </div>

  <h2>Financial Summary</h2>
  <table>
    <tbody>
      <tr><td>Opening Cash Balance</td><td class="right">INR {{ number_format($openingCash, 2) }}</td></tr>
      <tr><td>Opening Bank Balance</td><td class="right">INR {{ number_format($openingBank, 2) }}</td></tr>
      <tr class="total-row"><td>Total Opening Balance</td><td class="right">INR {{ number_format($totalOpening, 2) }}</td></tr>
      <tr><td>Total Income (incl. App Payments: INR {{ number_format($appPaymentsTotal, 2) }})</td><td class="right green">INR {{ number_format($totalIncome, 2) }}</td></tr>
      <tr><td>Total Expenses</td><td class="right red">INR {{ number_format($totalExpenses, 2) }}</td></tr>
      <tr class="total-row">
        <td>{{ $isProfit ? 'Net Profit' : 'Net Loss' }}</td>
        <td class="right {{ $isProfit ? 'green' : 'red' }}">{{ $isProfit ? '+' : '-' }}INR {{ number_format(abs($netProfitLoss), 2) }}</td>
      </tr>
      <tr><td>Closing Cash Balance</td><td class="right">INR {{ number_format($closingCash, 2) }}</td></tr>
      <tr><td>Closing Bank Balance</td><td class="right">INR {{ number_format($closingBank, 2) }}</td></tr>
      <tr class="total-row"><td>Total Closing Balance</td><td class="right">INR {{ number_format($totalClosing, 2) }}</td></tr>
    </tbody>
  </table>

  <h2>Income Breakdown</h2>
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
        <td>Total Income</td>
        <td class="right">{{ $incomeTxns->count() }}</td>
        <td class="right">{{ number_format($totalIncome, 2) }}</td>
      </tr>
    </tbody>
  </table>

  <h2>Expense Breakdown</h2>
  <table>
    <thead>
      <tr><th>Category</th><th class="right">Transactions</th><th class="right">Amount (INR)</th></tr>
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
        <td>Total Expenses</td>
        <td class="right">{{ $expenseTxns->count() }}</td>
        <td class="right">{{ number_format($totalExpenses, 2) }}</td>
      </tr>
    </tbody>
  </table>

  <h2>Transaction History</h2>
  <table>
    <thead>
      <tr>
        <th>Date</th>
        <th>Type</th>
        <th>Category</th>
        <th>Description</th>
        <th>Book</th>
        <th class="right">Amount (INR)</th>
      </tr>
    </thead>
    <tbody>
      @forelse($transactions as $t)
        <tr>
          <td>{{ $t->transaction_date?->format('d M Y') }}</td>
          <td>{{ $t->type }}</td>
          <td>{{ $t->category }}</td>
          <td>{{ $t->description }}</td>
          <td>{{ $t->book_type }}</td>
          <td class="right">{{ number_format($t->amount, 2) }}</td>
        </tr>
      @empty
        <tr><td colspan="6">No transactions in this period.</td></tr>
      @endforelse
    </tbody>
  </table>
</body>
</html>
