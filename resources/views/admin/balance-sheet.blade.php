@extends('layouts.admin')
@section('title', $unit ? ($unit->name . ' — Balance Sheet') : 'Overall Balance Sheet')
@section('page_title', $unit ? ($unit->name . ' — Balance Sheet') : 'Overall Balance Sheet')

@section('content')
  <style>
    .bs-overview-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
      gap: 16px;
      margin-bottom: 18px;
    }
    .bs-overview-grid > .card {
      min-width: 0;
      margin-bottom: 0;
    }
    .tw table.bs-compact-table {
      min-width: 0 !important;
      width: 100%;
    }
    table.bs-table tfoot td {
      padding: 11px 13px;
      font-size: 12px;
      color: var(--text);
      border-top: 1px solid var(--border);
      vertical-align: middle;
      white-space: nowrap;
    }
    .bs-num {
      text-align: right !important;
    }
  </style>

  {{-- ── FILTER & ACTION BAR ── --}}
  <div class="card" style="margin-bottom:18px;">
    <div class="ch" style="flex-wrap:wrap;gap:10px;">
      <div class="ct">
        <a href="{{ route('admin.balance-sheet') }}" class="btn bo bsm" style="margin-right:8px;">
          <i class="fas fa-arrow-left"></i> All Units
        </a>
        <i class="fas fa-balance-scale"></i>
        {{ $unit ? ($unit->name . ' (' . $unit->formatted_id . ')') : 'Overall Consolidated Balance Sheet' }}
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <button class="btn bp bsm" onclick="om('addTxnM')">
          <i class="fas fa-plus"></i> Add Transaction
        </button>
        <form method="POST" action="{{ route('admin.balance-sheet.sync') }}" style="display:inline;">
          @csrf
          <button type="submit" class="btn bo bsm">
            <i class="fas fa-sync-alt"></i> Sync App Payments
          </button>
        </form>
        <a class="btn bo bsm" href="{{ $unit ? route('admin.audit-report.unit', $unit) : route('admin.audit-report') }}">
          <i class="fas fa-file-signature"></i> Audit Report
        </a>
        <a class="btn bo bsm" href="{{ route('admin.balance-sheet.export.csv', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'period_id' => $period?->id, 'unit_id' => $unit?->id]) }}">
          <i class="fas fa-file-csv"></i> Export CSV
        </a>
        <a class="btn bo bsm" href="{{ route('admin.balance-sheet.export.pdf', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'period_id' => $period?->id, 'unit_id' => $unit?->id]) }}">
          <i class="fas fa-file-pdf"></i> Export PDF
        </a>
      </div>
    </div>

    <form method="GET" action="{{ $unit ? route('admin.balance-sheet.unit', $unit) : route('admin.balance-sheet.overall') }}" style="padding:14px 18px;display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
      <div class="fg" style="margin:0;min-width:150px;">
        <label>From Date</label>
        <input type="date" name="date_from" value="{{ $dateFrom }}">
      </div>
      <div class="fg" style="margin:0;min-width:150px;">
        <label>To Date</label>
        <input type="date" name="date_to" value="{{ $dateTo }}">
      </div>
      <button type="submit" class="btn bp bsm" style="height:36px;">
        <i class="fas fa-filter"></i> Apply Range
      </button>
      <a href="{{ $unit ? route('admin.balance-sheet.unit', $unit) : route('admin.balance-sheet.overall') }}" class="btn bo bsm" style="height:36px;display:inline-flex;align-items:center;">
        <i class="fas fa-times"></i> Clear
      </a>
    </form>
  </div>

  {{-- ── TOP KPI ROW: INCOME, EXPENSE, P&L, APP PAYMENTS ── --}}
  <div class="sg">
    <div class="sc">
      <div class="st">
        <div class="si" style="background:rgba(52,211,153,0.15);color:var(--green);"><i class="fas fa-arrow-trend-up"></i></div>
        <span class="str" style="background:rgba(52,211,153,0.15);color:var(--green);">Income</span>
      </div>
      <div class="sv" style="color:var(--green);">₹{{ number_format($totalIncome, 2) }}</div>
      <div class="sl2">Total Income ({{ $incomeTxns->count() }} txns)</div>
    </div>

    <div class="sc">
      <div class="st">
        <div class="si" style="background:rgba(248,113,113,0.15);color:var(--red);"><i class="fas fa-arrow-trend-down"></i></div>
        <span class="str" style="background:rgba(248,113,113,0.15);color:var(--red);">Expenses</span>
      </div>
      <div class="sv" style="color:var(--red);">₹{{ number_format($totalExpenses, 2) }}</div>
      <div class="sl2">Total Expenses ({{ $expenseTxns->count() }} txns)</div>
    </div>

    <div class="sc" style="{{ !$isProfit ? 'border:1.5px solid rgba(239,68,68,0.55);background:rgba(239,68,68,0.08);' : '' }}">
      <div class="st">
        <div class="si" style="background:{{ $isProfit ? 'rgba(52,211,153,0.15)' : 'rgba(239,68,68,0.22)' }};color:{{ $isProfit ? 'var(--green)' : 'var(--red)' }};">
          <i class="fas fa-chart-line"></i>
        </div>
        <span class="str" style="background:{{ $isProfit ? 'rgba(52,211,153,0.15)' : '#ef4444' }};color:{{ $isProfit ? 'var(--green)' : '#fff' }};font-weight:700;">
          {{ $isProfit ? 'Net Profit' : 'NET LOSS' }}
        </span>
      </div>
      <div class="sv" style="color:{{ $isProfit ? 'var(--green)' : 'var(--red)' }};">
        {{ $isProfit ? '+' : '-' }}₹{{ number_format(abs($netProfitLoss), 2) }}
      </div>
      <div class="sl2">Profit &amp; Loss (Income − Expenses)</div>
    </div>

    <div class="sc">
      <div class="st">
        <div class="si" style="background:rgba(79,142,247,0.15);color:var(--accent-2);"><i class="fas fa-mobile-screen-button"></i></div>
        <span class="str" style="background:rgba(79,142,247,0.15);color:var(--accent-2);">App</span>
      </div>
      <div class="sv" style="color:var(--accent-2);">₹{{ number_format($appPaymentsTotal, 2) }}</div>
      <div class="sl2">Mobile App Payments</div>
    </div>
  </div>

  {{-- ── SECOND ROW: OPENING & CLOSING BALANCES (CASH & BANK) ── --}}
  <div class="sg">
    <div class="sc">
      <div class="st">
        <div class="si" style="background:rgba(245,200,66,0.15);color:var(--gold);"><i class="fas fa-door-open"></i></div>
      </div>
      <div class="sv">₹{{ number_format($totalOpening, 2) }}</div>
      <div class="sl2">Opening Balance (Cash: ₹{{ number_format($openingCash, 2) }} | Bank: ₹{{ number_format($openingBank, 2) }})</div>
    </div>

    <div class="sc">
      <div class="st">
        <div class="si" style="background:rgba(52,211,153,0.15);color:var(--green);"><i class="fas fa-money-bill-wave"></i></div>
      </div>
      <div class="sv">₹{{ number_format($closingCash, 2) }}</div>
      <div class="sl2">Closing Cash (+₹{{ number_format($cashReceipts, 2) }} / −₹{{ number_format($cashPayments, 2) }})</div>
    </div>

    <div class="sc">
      <div class="st">
        <div class="si" style="background:rgba(167,139,250,0.15);color:var(--purple);"><i class="fas fa-university"></i></div>
      </div>
      <div class="sv">₹{{ number_format($closingBank, 2) }}</div>
      <div class="sl2">Closing Bank (+₹{{ number_format($bankDeposits, 2) }} / −₹{{ number_format($bankWithdrawals, 2) }})</div>
    </div>

    <div class="sc">
      <div class="st">
        <div class="si" style="background:rgba(79,142,247,0.15);color:var(--accent-2);"><i class="fas fa-vault"></i></div>
      </div>
      <div class="sv">₹{{ number_format($totalClosing, 2) }}</div>
      <div class="sl2">Total Closing Balance (Cash + Bank)</div>
    </div>
  </div>

  {{-- ── TAB NAVIGATION ── --}}
  <div style="display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;">
    <button class="btn bp bsm bs-tab-btn" data-tab="tabOverview" onclick="switchBsTab('tabOverview', this)">
      <i class="fas fa-chart-pie"></i> Overview &amp; Transactions
    </button>
    <button class="btn bo bsm bs-tab-btn" data-tab="tabCashBook" onclick="switchBsTab('tabCashBook', this)">
      <i class="fas fa-money-bill-wave"></i> Cash Book ({{ count($cashBookRows) }})
    </button>
    <button class="btn bo bsm bs-tab-btn" data-tab="tabBankBook" onclick="switchBsTab('tabBankBook', this)">
      <i class="fas fa-university"></i> Bank Book ({{ count($bankBookRows) }})
    </button>
  </div>

  {{-- ── TAB 1: OVERVIEW (INCOME BREAKDOWN, EXPENSE BREAKDOWN & P&L, TRANSACTION HISTORY) ── --}}
  <div id="tabOverview" class="bs-tab-pane">
    <div class="bs-overview-grid">

      {{-- INCOME DETAILS BREAKDOWN --}}
      <div class="card">
        <div class="ch">
          <div class="ct"><i class="fas fa-arrow-down" style="color:var(--green);"></i> Income Details Breakdown</div>
          <span style="font-size:12px;font-weight:700;color:var(--green);">₹{{ number_format($totalIncome, 2) }}</span>
        </div>
        <div class="tw">
          <table class="bs-table bs-compact-table">
            <thead>
              <tr>
                <th>Income Source / Category</th>
                <th class="bs-num">Txns</th>
                <th class="bs-num">Amount</th>
              </tr>
            </thead>
            <tbody>
              @forelse($incomeByCategory as $row)
                <tr>
                  <td><strong>{{ $row['category'] }}</strong></td>
                  <td class="bs-num">{{ $row['count'] }}</td>
                  <td class="bs-num" style="color:var(--green);font-weight:600;">₹{{ number_format($row['total'], 2) }}</td>
                </tr>
              @empty
                <tr><td colspan="3" style="text-align:center;color:var(--text-dim);">No income recorded in this period.</td></tr>
              @endforelse
            </tbody>
            <tfoot>
              <tr style="background:rgba(52,211,153,0.06);font-weight:700;">
                <td>Total Income</td>
                <td class="bs-num">{{ $incomeTxns->count() }}</td>
                <td class="bs-num" style="color:var(--green);">₹{{ number_format($totalIncome, 2) }}</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      {{-- EXPENSE BREAKDOWN & P&L --}}
      <div class="card">
        <div class="ch">
          <div class="ct"><i class="fas fa-arrow-up" style="color:var(--red);"></i> Expense Breakdown &amp; P&amp;L</div>
          <span style="font-size:12px;font-weight:700;color:var(--red);">₹{{ number_format($totalExpenses, 2) }}</span>
        </div>
        <div class="tw">
          <table class="bs-table bs-compact-table">
            <thead>
              <tr>
                <th>Expense Category</th>
                <th class="bs-num">Entries</th>
                <th class="bs-num">Amount</th>
              </tr>
            </thead>
            <tbody>
              @forelse($expenseByCategory as $row)
                <tr>
                  <td><strong>{{ $row['category'] }}</strong></td>
                  <td class="bs-num">{{ $row['count'] }}</td>
                  <td class="bs-num" style="color:var(--red);font-weight:600;">₹{{ number_format($row['total'], 2) }}</td>
                </tr>
              @empty
                <tr><td colspan="3" style="text-align:center;color:var(--text-dim);">No expenses recorded in this period.</td></tr>
              @endforelse
            </tbody>
            <tfoot>
              <tr style="background:rgba(248,113,113,0.06);font-weight:700;">
                <td>Total Expenses</td>
                <td class="bs-num">{{ $expenseTxns->count() }}</td>
                <td class="bs-num" style="color:var(--red);">₹{{ number_format($totalExpenses, 2) }}</td>
              </tr>
              <tr style="background:{{ $isProfit ? 'rgba(52,211,153,0.08)' : 'rgba(239,68,68,0.16)' }};font-weight:700;">
                <td style="color:{{ $isProfit ? 'var(--green)' : 'var(--red)' }};{{ !$isProfit ? 'border-left:4px solid #ef4444;' : '' }}">
                  {{ $isProfit ? 'Profit' : 'Loss' }}
                  @if(!$isProfit)
                    <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 7px;border-radius:999px;font-size:10px;font-weight:700;background:#ef4444;color:#fff;margin-left:6px;">
                      LOSS
                    </span>
                  @endif
                </td>
                <td class="bs-num" style="font-size:11px;color:var(--text-dim);">Net P&amp;L</td>
                <td class="bs-num" style="color:{{ $isProfit ? 'var(--green)' : 'var(--red)' }};font-weight:700;">
                  {{ $isProfit ? '+' : '-' }}₹{{ number_format(abs($netProfitLoss), 2) }}
                </td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

    </div>

    {{-- TRANSACTION HISTORY (VISIBLE DIRECTLY BELOW BREAKDOWNS) --}}
    <div class="card">
      <div class="ch" style="flex-wrap:wrap;gap:8px;">
        <div class="ct"><i class="fas fa-history"></i> Transaction History ({{ $transactions->count() }})</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
          <span id="bsPageInfo" style="font-size:12px;color:var(--text-dim);margin-right:4px;"></span>
          <select id="bsFilterType" onchange="filterBsTable()" style="padding:5px 8px;border-radius:6px;border:1px solid var(--border);font-size:12px;">
            <option value="">All Types</option>
            <option value="INCOME">Income</option>
            <option value="EXPENSE">Expense</option>
            <option value="TRANSFER">Transfer</option>
          </select>
          <select id="bsFilterBook" onchange="filterBsTable()" style="padding:5px 8px;border-radius:6px;border:1px solid var(--border);font-size:12px;">
            <option value="">All Books</option>
            <option value="CASH">Cash</option>
            <option value="BANK">Bank</option>
          </select>
          <input type="text" id="bsSearch" placeholder="Search description, party, ref..." oninput="filterBsTable()"
                 style="padding:5px 10px;border-radius:6px;border:1px solid var(--border);font-size:12px;min-width:200px;">
        </div>
      </div>

      <div class="tw">
        <table id="bsTxnTable" style="min-width:980px;">
          <thead>
            <tr>
              <th>TXN #</th>
              <th>Date</th>
              <th>Type</th>
              <th>Category</th>
              <th>Method</th>
              <th>Reference / Receipt</th>
              <th>Description</th>
              <th class="bs-num">Amount</th>
            </tr>
          </thead>
          <tbody>
            @forelse($transactions as $t)
              @php
                $txnCode = match ($t->source_type) {
                  'expense'              => 'EXP-' . str_pad((string) $t->source_id, 6, '0', STR_PAD_LEFT),
                  'scheme_fee_due'       => 'SF-' . str_pad((string) $t->source_id, 6, '0', STR_PAD_LEFT),
                  'monthly_fee_due'      => 'MF-' . str_pad((string) $t->source_id, 6, '0', STR_PAD_LEFT),
                  'other_fee_payment'    => 'OF-' . str_pad((string) $t->source_id, 6, '0', STR_PAD_LEFT),
                  'fundraising_donation' => 'FD-' . str_pad((string) $t->source_id, 6, '0', STR_PAD_LEFT),
                  'payment'              => 'PAY-' . str_pad((string) $t->source_id, 6, '0', STR_PAD_LEFT),
                  'payment_transaction'  => 'APP-' . str_pad((string) $t->source_id, 6, '0', STR_PAD_LEFT),
                  default                => 'MAN-' . str_pad((string) $t->id, 6, '0', STR_PAD_LEFT),
                };
              @endphp
              <tr data-type="{{ $t->type }}" data-book="{{ $t->book_type }}"
                  data-search="{{ strtolower($txnCode . ' ' . $t->description . ' ' . $t->category . ' ' . ($t->party_name ?? '') . ' ' . ($t->reference_number ?? '')) }}">
                <td style="font-weight:600;font-family:monospace;font-size:11px;">{{ $txnCode }}</td>
                <td>{{ $t->transaction_date?->format('d M Y') }}</td>
                <td>
                  @if($t->type === 'INCOME')
                    <span class="badge" style="background:rgba(52,211,153,0.15);color:var(--green);">INCOME</span>
                  @elseif($t->type === 'EXPENSE')
                    <span class="badge" style="background:rgba(248,113,113,0.15);color:var(--red);">EXPENSE</span>
                  @else
                    <span class="badge" style="background:rgba(79,142,247,0.15);color:var(--accent-2);">TRANSFER</span>
                  @endif
                </td>
                <td>{{ $t->category }}</td>
                <td>{{ ucfirst(strtolower($t->payment_method ?? ($t->book_type === 'CASH' ? 'Cash' : 'Online'))) }}</td>
                <td style="font-size:11px;color:var(--text-dim);">{{ $t->reference_number ?: '—' }}</td>
                <td style="white-space:normal;min-width:220px;">
                  {{ $t->description }}
                  @if($t->party_name && $t->party_name !== '—')
                    <span style="color:var(--text-dim);">— {{ $t->party_name }}</span>
                  @endif
                </td>
                <td class="bs-num" style="font-weight:700;color:{{ $t->type === 'INCOME' ? 'var(--green)' : ($t->type === 'EXPENSE' ? 'var(--red)' : 'var(--accent-2)') }};">
                  {{ $t->type === 'INCOME' ? '+' : ($t->type === 'EXPENSE' ? '-' : '⇄') }}₹{{ number_format($t->amount, 2) }}
                </td>
              </tr>
            @empty
              <tr><td colspan="8" style="text-align:center;color:var(--text-dim);">No transactions found for this date range.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div id="bsPaginationBar" style="padding:12px 18px;border-top:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div id="bsShowingText" style="font-size:12px;color:var(--text-dim);"></div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <select id="bsPerPage" onchange="bsCurrentPage=1;renderBsPagination();" style="padding:4px 8px;border-radius:6px;border:1px solid var(--border);font-size:12px;">
            <option value="15" selected>15 / page</option>
            <option value="25">25 / page</option>
            <option value="50">50 / page</option>
            <option value="100">100 / page</option>
          </select>
          <div id="bsPageButtons" style="display:flex;gap:4px;align-items:center;flex-wrap:wrap;"></div>
        </div>
      </div>
    </div>
  </div>

  {{-- ── TAB 2: CASH BOOK ── --}}
  <div id="tabCashBook" class="bs-tab-pane" style="display:none;">
    <div class="card">
      <div class="ch">
        <div class="ct"><i class="fas fa-money-bill-wave"></i> Cash Book</div>
        <div style="font-size:12px;">
          Opening: <strong>₹{{ number_format($openingCash, 2) }}</strong> &nbsp;|&nbsp;
          Closing: <strong style="color:var(--green);">₹{{ number_format($closingCash, 2) }}</strong>
        </div>
      </div>
      <div class="tw">
        <table style="min-width:780px;">
          <thead>
            <tr>
              <th>Date</th>
              <th>Description</th>
              <th>Category</th>
              <th>Party</th>
              <th>Receipt (+)</th>
              <th>Payment (−)</th>
              <th>Balance</th>
            </tr>
          </thead>
          <tbody>
            @forelse($cashBookRows as $row)
              @php $t = $row['transaction']; @endphp
              <tr>
                <td>{{ $t->transaction_date?->format('d M Y') }}</td>
                <td>{{ $t->description }}</td>
                <td>{{ $t->category }}</td>
                <td>{{ $t->party_name ?? '—' }}</td>
                <td style="color:var(--green);font-weight:600;">
                  {{ $row['inflow'] > 0 ? '₹' . number_format($row['inflow'], 2) : '—' }}
                </td>
                <td style="color:var(--red);font-weight:600;">
                  {{ $row['outflow'] > 0 ? '₹' . number_format($row['outflow'], 2) : '—' }}
                </td>
                <td style="font-weight:700;">₹{{ number_format($row['balance'], 2) }}</td>
              </tr>
            @empty
              <tr><td colspan="7" style="text-align:center;color:var(--text-dim);">No cash transactions in this period.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  {{-- ── TAB 3: BANK BOOK ── --}}
  <div id="tabBankBook" class="bs-tab-pane" style="display:none;">
    <div class="card">
      <div class="ch">
        <div class="ct"><i class="fas fa-university"></i> Bank Book</div>
        <div style="font-size:12px;">
          Opening: <strong>₹{{ number_format($openingBank, 2) }}</strong> &nbsp;|&nbsp;
          Closing: <strong style="color:var(--accent-2);">₹{{ number_format($closingBank, 2) }}</strong>
        </div>
      </div>
      <div class="tw">
        <table style="min-width:820px;">
          <thead>
            <tr>
              <th>Date</th>
              <th>Description</th>
              <th>Category</th>
              <th>Method / Ref</th>
              <th>Deposit (+)</th>
              <th>Withdrawal (−)</th>
              <th>Balance</th>
            </tr>
          </thead>
          <tbody>
            @forelse($bankBookRows as $row)
              @php $t = $row['transaction']; @endphp
              <tr>
                <td>{{ $t->transaction_date?->format('d M Y') }}</td>
                <td>{{ $t->description }}</td>
                <td>{{ $t->category }}</td>
                <td>{{ $t->payment_method ?? '—' }} {{ $t->reference_number ? '· ' . $t->reference_number : '' }}</td>
                <td style="color:var(--green);font-weight:600;">
                  {{ $row['inflow'] > 0 ? '₹' . number_format($row['inflow'], 2) : '—' }}
                </td>
                <td style="color:var(--red);font-weight:600;">
                  {{ $row['outflow'] > 0 ? '₹' . number_format($row['outflow'], 2) : '—' }}
                </td>
                <td style="font-weight:700;">₹{{ number_format($row['balance'], 2) }}</td>
              </tr>
            @empty
              <tr><td colspan="7" style="text-align:center;color:var(--text-dim);">No bank transactions in this period.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>



  {{-- ── MODAL: DIRECT TRANSACTION ENTRY ── --}}
  <div class="mo" id="addTxnM">
    <div class="md">
      <div class="mh">
        <span class="mt2">Direct Transaction Entry</span>
        <button type="button" class="mc3" onclick="cm('addTxnM')"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="{{ route('admin.balance-sheet.transactions.store') }}">
        @csrf
        @if($unit)
          <input type="hidden" name="unit_id" value="{{ $unit->id }}">
        @endif
        <div class="fgrid">
          <div class="fg">
            <label>Transaction Type *</label>
            <select name="type" id="addTxnType" required onchange="onTxnTypeChange('add')">
              <option value="INCOME">Income (Receipt)</option>
              <option value="EXPENSE">Expense (Payment)</option>
              <option value="TRANSFER">Cash ↔ Bank Transfer</option>
            </select>
          </div>
          <div class="fg">
            <label>Date *</label>
            <input type="date" name="transaction_date" required value="{{ now()->toDateString() }}">
          </div>
          <div class="fg">
            <label>Category *</label>
            <select name="category" id="addTxnCategory" required></select>
          </div>
          <div class="fg">
            <label>Amount (₹) *</label>
            <input type="number" step="0.01" min="0.01" name="amount" required placeholder="0.00">
          </div>
          <div class="fg s2">
            <label>Description *</label>
            <input type="text" name="description" required placeholder="e.g. Hall rent, Cash donation, Bank deposit">
          </div>
          <div class="fg" id="addBookWrap">
            <label>Book (Cash / Bank) *</label>
            <select name="book_type" id="addBookType">
              <option value="CASH">Cash Book</option>
              <option value="BANK">Bank Book</option>
            </select>
          </div>
          <div class="fg" id="addTransferWrap" style="display:none;">
            <label>Transfer Direction *</label>
            <select name="transfer_direction" id="addTransferDir">
              <option value="CASH_TO_BANK">Cash → Bank (Deposit)</option>
              <option value="BANK_TO_CASH">Bank → Cash (Withdrawal)</option>
            </select>
          </div>
          <div class="fg">
            <label>Payment Method</label>
            <select name="payment_method">
              <option value="CASH">CASH</option>
              <option value="BANK_TRANSFER">BANK TRANSFER</option>
              <option value="UPI">UPI</option>
              <option value="CHEQUE">CHEQUE</option>
              <option value="CARD">CARD</option>
            </select>
          </div>
          <div class="fg">
            <label>Payer / Payee Name</label>
            <input type="text" name="party_name" placeholder="Optional">
          </div>
          <div class="fg">
            <label>Reference / Receipt No.</label>
            <input type="text" name="reference_number" placeholder="Optional">
          </div>
          <div class="fg s2">
            <label>Notes</label>
            <input type="text" name="notes" placeholder="Optional remarks">
          </div>
        </div>
        <div class="ff">
          <button type="button" class="btn bo" onclick="cm('addTxnM')">Cancel</button>
          <button type="submit" class="btn bp"><i class="fas fa-save"></i> Save Transaction</button>
        </div>
      </form>
    </div>
  </div>

  {{-- ── MODAL: EDIT MANUAL TRANSACTION ── --}}
  <div class="mo" id="editTxnM">
    <div class="md">
      <div class="mh">
        <span class="mt2">Edit Manual Transaction</span>
        <button type="button" class="mc3" onclick="cm('editTxnM')"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="{{ route('admin.balance-sheet.transactions.update') }}">
        @csrf
        <input type="hidden" name="id" id="editTxnId">
        <div class="fgrid">
          <div class="fg">
            <label>Transaction Type *</label>
            <select name="type" id="editTxnType" required onchange="onTxnTypeChange('edit')">
              <option value="INCOME">Income (Receipt)</option>
              <option value="EXPENSE">Expense (Payment)</option>
              <option value="TRANSFER">Cash ↔ Bank Transfer</option>
            </select>
          </div>
          <div class="fg">
            <label>Date *</label>
            <input type="date" name="transaction_date" id="editTxnDate" required>
          </div>
          <div class="fg">
            <label>Category *</label>
            <select name="category" id="editTxnCategory" required></select>
          </div>
          <div class="fg">
            <label>Amount (₹) *</label>
            <input type="number" step="0.01" min="0.01" name="amount" id="editTxnAmount" required>
          </div>
          <div class="fg s2">
            <label>Description *</label>
            <input type="text" name="description" id="editTxnDesc" required>
          </div>
          <div class="fg" id="editBookWrap">
            <label>Book (Cash / Bank) *</label>
            <select name="book_type" id="editBookType">
              <option value="CASH">Cash Book</option>
              <option value="BANK">Bank Book</option>
            </select>
          </div>
          <div class="fg" id="editTransferWrap" style="display:none;">
            <label>Transfer Direction *</label>
            <select name="transfer_direction" id="editTransferDir">
              <option value="CASH_TO_BANK">Cash → Bank (Deposit)</option>
              <option value="BANK_TO_CASH">Bank → Cash (Withdrawal)</option>
            </select>
          </div>
          <div class="fg">
            <label>Payment Method</label>
            <select name="payment_method" id="editTxnMethod">
              <option value="CASH">CASH</option>
              <option value="BANK_TRANSFER">BANK TRANSFER</option>
              <option value="UPI">UPI</option>
              <option value="CHEQUE">CHEQUE</option>
              <option value="CARD">CARD</option>
            </select>
          </div>
          <div class="fg">
            <label>Payer / Payee Name</label>
            <input type="text" name="party_name" id="editTxnParty">
          </div>
          <div class="fg">
            <label>Reference / Receipt No.</label>
            <input type="text" name="reference_number" id="editTxnRef">
          </div>
          <div class="fg s2">
            <label>Notes</label>
            <input type="text" name="notes" id="editTxnNotes">
          </div>
        </div>
        <div class="ff">
          <button type="button" class="btn bo" onclick="cm('editTxnM')">Cancel</button>
          <button type="submit" class="btn bp"><i class="fas fa-save"></i> Update Transaction</button>
        </div>
      </form>
    </div>
  </div>

@endsection

@section('scripts')
<script>
  const BS_CATEGORIES = {
    INCOME: @json($incomeCategories),
    EXPENSE: @json($expenseCategories),
    TRANSFER: @json($transferCategories)
  };

  function switchBsTab(tabId, btn) {
    document.querySelectorAll('.bs-tab-pane').forEach(p => p.style.display = 'none');
    document.getElementById(tabId).style.display = 'block';
    document.querySelectorAll('.bs-tab-btn').forEach(b => {
      b.classList.remove('bp');
      b.classList.add('bo');
    });
    btn.classList.remove('bo');
    btn.classList.add('bp');
  }

  function onTxnTypeChange(prefix, selectedCategory = null) {
    const type = document.getElementById(prefix + 'TxnType').value;
    const catSelect = document.getElementById(prefix + 'TxnCategory');
    const bookWrap = document.getElementById(prefix + 'BookWrap');
    const transferWrap = document.getElementById(prefix + 'TransferWrap');

    catSelect.innerHTML = '';
    (BS_CATEGORIES[type] || []).forEach(c => {
      const opt = document.createElement('option');
      opt.value = c;
      opt.textContent = c;
      if (selectedCategory && selectedCategory === c) opt.selected = true;
      catSelect.appendChild(opt);
    });

    if (type === 'TRANSFER') {
      bookWrap.style.display = 'none';
      transferWrap.style.display = 'block';
    } else {
      bookWrap.style.display = 'block';
      transferWrap.style.display = 'none';
    }
  }

  function openEditTxn(txn) {
    document.getElementById('editTxnId').value = txn.id;
    document.getElementById('editTxnType').value = txn.type;
    onTxnTypeChange('edit', txn.category);
    document.getElementById('editTxnDate').value = (txn.transaction_date || '').substring(0, 10);
    document.getElementById('editTxnAmount').value = txn.amount;
    document.getElementById('editTxnDesc').value = txn.description || '';
    document.getElementById('editBookType').value = txn.book_type || 'CASH';
    if (txn.transfer_direction) {
      document.getElementById('editTransferDir').value = txn.transfer_direction;
    }
    document.getElementById('editTxnMethod').value = txn.payment_method || 'CASH';
    document.getElementById('editTxnParty').value = txn.party_name || '';
    document.getElementById('editTxnRef').value = txn.reference_number || '';
    document.getElementById('editTxnNotes').value = txn.notes || '';
    om('editTxnM');
  }

  let bsCurrentPage = 1;

  function filterBsTable() {
    bsCurrentPage = 1;
    renderBsPagination();
  }

  function goToBsPage(page) {
    bsCurrentPage = page;
    renderBsPagination();
  }

  function renderBsPagination() {
    const type = document.getElementById('bsFilterType').value;
    const book = document.getElementById('bsFilterBook').value;
    const search = document.getElementById('bsSearch').value.toLowerCase().trim();
    const perPage = parseInt(document.getElementById('bsPerPage').value, 10) || 15;

    const allRows = Array.from(document.querySelectorAll('#bsTxnTable tbody tr[data-type]'));
    const matchingRows = [];

    allRows.forEach(tr => {
      const matchType = !type || tr.dataset.type === type;
      const matchBook = !book || tr.dataset.book === book;
      const matchSearch = !search || tr.dataset.search.includes(search);
      tr.style.display = 'none';
      if (matchType && matchBook && matchSearch) {
        matchingRows.push(tr);
      }
    });

    const total = matchingRows.length;
    const totalPages = Math.max(1, Math.ceil(total / perPage));
    if (bsCurrentPage > totalPages) bsCurrentPage = totalPages;
    if (bsCurrentPage < 1) bsCurrentPage = 1;

    const startIdx = (bsCurrentPage - 1) * perPage;
    const endIdx = Math.min(startIdx + perPage, total);

    for (let i = startIdx; i < endIdx; i++) {
      matchingRows[i].style.display = '';
    }

    const pageInfo = document.getElementById('bsPageInfo');
    const showingText = document.getElementById('bsShowingText');
    const buttonsWrap = document.getElementById('bsPageButtons');

    if (total === 0) {
      pageInfo.textContent = 'Page 0 of 0';
      showingText.textContent = 'Showing 0 transactions';
      buttonsWrap.innerHTML = '';
      return;
    }

    pageInfo.textContent = `Page ${bsCurrentPage} of ${totalPages}`;
    showingText.textContent = `Showing ${startIdx + 1}–${endIdx} of ${total} transactions`;

    let html = `<button type="button" class="btn bo bsm" ${bsCurrentPage === 1 ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : `onclick="goToBsPage(${bsCurrentPage - 1})"`}>Prev</button>`;

    const pages = [];
    for (let p = 1; p <= totalPages; p++) {
      if (p === 1 || p === totalPages || Math.abs(p - bsCurrentPage) <= 1) {
        pages.push(p);
      } else if (pages[pages.length - 1] !== '...') {
        pages.push('...');
      }
    }

    pages.forEach(p => {
      if (p === '...') {
        html += `<span style="padding:0 4px;color:var(--text-dim);font-size:12px;">…</span>`;
      } else {
        const cls = p === bsCurrentPage ? 'bp' : 'bo';
        html += `<button type="button" class="btn ${cls} bsm" onclick="goToBsPage(${p})">${p}</button>`;
      }
    });

    html += `<button type="button" class="btn bo bsm" ${bsCurrentPage === totalPages ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : `onclick="goToBsPage(${bsCurrentPage + 1})"`}>Next</button>`;
    buttonsWrap.innerHTML = html;
  }

  document.addEventListener('DOMContentLoaded', () => {
    onTxnTypeChange('add');
    renderBsPagination();
  });
</script>
@endsection
