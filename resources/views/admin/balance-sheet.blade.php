@extends('layouts.admin')
@section('title', 'Balance Sheet')
@section('page_title', 'Balance Sheet & Financial Ledger')

@section('content')

  {{-- ── FILTER & ACTION BAR ── --}}
  <div class="card" style="margin-bottom:18px;">
    <div class="ch" style="flex-wrap:wrap;gap:10px;">
      <div class="ct"><i class="fas fa-balance-scale"></i> Financial Period &amp; Controls</div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <button class="btn bp bsm" onclick="om('addTxnM')">
          <i class="fas fa-plus"></i> Add Transaction
        </button>
        <button class="btn bo bsm" onclick="om('openingBalanceM')">
          <i class="fas fa-wallet"></i> Set Opening Balance
        </button>
        <form method="POST" action="{{ route('admin.balance-sheet.sync') }}" style="display:inline;">
          @csrf
          <button type="submit" class="btn bo bsm">
            <i class="fas fa-sync-alt"></i> Sync App Payments
          </button>
        </form>
        <a class="btn bo bsm" href="{{ route('admin.balance-sheet.export.csv', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'period_id' => $period?->id]) }}">
          <i class="fas fa-file-csv"></i> Export CSV
        </a>
        <a class="btn bo bsm" href="{{ route('admin.balance-sheet.export.pdf', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'period_id' => $period?->id]) }}">
          <i class="fas fa-file-pdf"></i> Export PDF
        </a>
      </div>
    </div>

    <form method="GET" action="{{ route('admin.balance-sheet') }}" style="padding:14px 18px;display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
      <div class="fg" style="margin:0;min-width:200px;flex:1;">
        <label>Saved Financial Period</label>
        <select name="period_id" onchange="if(this.value){ this.form.submit(); }">
          <option value="">— Custom Date Range —</option>
          @foreach($periods as $p)
            <option value="{{ $p->id }}" {{ ($period?->id === $p->id) ? 'selected' : '' }}>
              {{ $p->name }} ({{ $p->start_date->format('d M Y') }} - {{ $p->end_date->format('d M Y') }})
            </option>
          @endforeach
        </select>
      </div>
      <div class="fg" style="margin:0;min-width:150px;">
        <label>From Date</label>
        <input type="date" name="date_from" value="{{ $dateFrom }}" onchange="this.form.period_id.value='';">
      </div>
      <div class="fg" style="margin:0;min-width:150px;">
        <label>To Date</label>
        <input type="date" name="date_to" value="{{ $dateTo }}" onchange="this.form.period_id.value='';">
      </div>
      <button type="submit" class="btn bp bsm" style="height:36px;">
        <i class="fas fa-filter"></i> Apply Range
      </button>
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

    <div class="sc">
      <div class="st">
        <div class="si" style="background:{{ $isProfit ? 'rgba(52,211,153,0.15)' : 'rgba(248,113,113,0.15)' }};color:{{ $isProfit ? 'var(--green)' : 'var(--red)' }};">
          <i class="fas fa-chart-line"></i>
        </div>
        <span class="str" style="background:{{ $isProfit ? 'rgba(52,211,153,0.15)' : 'rgba(248,113,113,0.15)' }};color:{{ $isProfit ? 'var(--green)' : 'var(--red)' }};">
          {{ $isProfit ? 'Net Profit' : 'Net Loss' }}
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
      <i class="fas fa-chart-pie"></i> Income, Expenses &amp; P&amp;L
    </button>
    <button class="btn bo bsm bs-tab-btn" data-tab="tabCashBook" onclick="switchBsTab('tabCashBook', this)">
      <i class="fas fa-money-bill-wave"></i> Cash Book ({{ count($cashBookRows) }})
    </button>
    <button class="btn bo bsm bs-tab-btn" data-tab="tabBankBook" onclick="switchBsTab('tabBankBook', this)">
      <i class="fas fa-university"></i> Bank Book ({{ count($bankBookRows) }})
    </button>
    <button class="btn bo bsm bs-tab-btn" data-tab="tabHistory" onclick="switchBsTab('tabHistory', this)">
      <i class="fas fa-list"></i> All Transactions ({{ $transactions->count() }})
    </button>
  </div>

  {{-- ── TAB 1: OVERVIEW (INCOME BREAKDOWN, EXPENSE BREAKDOWN, P&L) ── --}}
  <div id="tabOverview" class="bs-tab-pane">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;margin-bottom:18px;">

      {{-- INCOME DETAILS --}}
      <div class="card" style="margin-bottom:0;">
        <div class="ch">
          <div class="ct"><i class="fas fa-plus-circle" style="color:var(--green);"></i> Income Details</div>
          <span style="font-size:12px;font-weight:700;color:var(--green);">₹{{ number_format($totalIncome, 2) }}</span>
        </div>
        <div class="tw">
          <table>
            <thead>
              <tr><th>Income Source</th><th>Txns</th><th>Amount</th><th>% Share</th></tr>
            </thead>
            <tbody>
              @forelse($incomeByCategory as $row)
                <tr>
                  <td><strong>{{ $row['category'] }}</strong></td>
                  <td>{{ $row['count'] }}</td>
                  <td style="color:var(--green);font-weight:600;">₹{{ number_format($row['total'], 2) }}</td>
                  <td>{{ $totalIncome > 0 ? number_format(($row['total'] / $totalIncome) * 100, 1) : 0 }}%</td>
                </tr>
              @empty
                <tr><td colspan="4" style="text-align:center;color:var(--text-dim);">No income recorded in this period.</td></tr>
              @endforelse
            </tbody>
            <tfoot>
              <tr style="background:rgba(52,211,153,0.08);font-weight:700;">
                <td>Total Income</td>
                <td>{{ $incomeTxns->count() }}</td>
                <td style="color:var(--green);">₹{{ number_format($totalIncome, 2) }}</td>
                <td>100%</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      {{-- EXPENSE DETAILS --}}
      <div class="card" style="margin-bottom:0;">
        <div class="ch">
          <div class="ct"><i class="fas fa-minus-circle" style="color:var(--red);"></i> Expense Details</div>
          <span style="font-size:12px;font-weight:700;color:var(--red);">₹{{ number_format($totalExpenses, 2) }}</span>
        </div>
        <div class="tw">
          <table>
            <thead>
              <tr><th>Expense Category</th><th>Txns</th><th>Amount</th><th>% Share</th></tr>
            </thead>
            <tbody>
              @forelse($expenseByCategory as $row)
                <tr>
                  <td><strong>{{ $row['category'] }}</strong></td>
                  <td>{{ $row['count'] }}</td>
                  <td style="color:var(--red);font-weight:600;">₹{{ number_format($row['total'], 2) }}</td>
                  <td>{{ $totalExpenses > 0 ? number_format(($row['total'] / $totalExpenses) * 100, 1) : 0 }}%</td>
                </tr>
              @empty
                <tr><td colspan="4" style="text-align:center;color:var(--text-dim);">No expenses recorded in this period.</td></tr>
              @endforelse
            </tbody>
            <tfoot>
              <tr style="background:rgba(248,113,113,0.08);font-weight:700;">
                <td>Total Expenses</td>
                <td>{{ $expenseTxns->count() }}</td>
                <td style="color:var(--red);">₹{{ number_format($totalExpenses, 2) }}</td>
                <td>100%</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

    </div>

    {{-- PROFIT & LOSS STATEMENT --}}
    <div class="card">
      <div class="ch">
        <div class="ct"><i class="fas fa-file-invoice-dollar"></i> Profit &amp; Loss Statement ({{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }})</div>
      </div>
      <div class="tw">
        <table>
          <tbody>
            <tr>
              <td>Scheme Fees</td>
              <td style="text-align:right;font-weight:600;">₹{{ number_format($schemeFeesTotal, 2) }}</td>
            </tr>
            <tr>
              <td>Other Fees</td>
              <td style="text-align:right;font-weight:600;">₹{{ number_format($otherFeesTotal, 2) }}</td>
            </tr>
            <tr>
              <td>Membership &amp; Monthly Fees</td>
              <td style="text-align:right;font-weight:600;">₹{{ number_format($membershipTotal, 2) }}</td>
            </tr>
            <tr>
              <td>Fundraising Contributions</td>
              <td style="text-align:right;font-weight:600;">₹{{ number_format($fundraisingTotal, 2) }}</td>
            </tr>
            <tr style="background:rgba(52,211,153,0.08);font-weight:700;">
              <td>Total Income (All Sources, incl. App Payments ₹{{ number_format($appPaymentsTotal, 2) }})</td>
              <td style="text-align:right;color:var(--green);">₹{{ number_format($totalIncome, 2) }}</td>
            </tr>
            <tr style="background:rgba(248,113,113,0.08);font-weight:700;">
              <td>Less: Total Expenses</td>
              <td style="text-align:right;color:var(--red);">− ₹{{ number_format($totalExpenses, 2) }}</td>
            </tr>
            <tr style="font-size:14px;font-weight:700;background:var(--card);">
              <td>{{ $isProfit ? 'Net Profit' : 'Net Loss' }}</td>
              <td style="text-align:right;color:{{ $isProfit ? 'var(--green)' : 'var(--red)' }};">
                {{ $isProfit ? '+' : '-' }}₹{{ number_format(abs($netProfitLoss), 2) }}
              </td>
            </tr>
          </tbody>
        </table>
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

  {{-- ── TAB 4: ALL TRANSACTIONS HISTORY ── --}}
  <div id="tabHistory" class="bs-tab-pane" style="display:none;">
    <div class="card">
      <div class="ch" style="flex-wrap:wrap;gap:8px;">
        <div class="ct"><i class="fas fa-list"></i> Transaction History</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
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
        <table id="bsTxnTable" style="min-width:960px;">
          <thead>
            <tr>
              <th>Date</th>
              <th>Type</th>
              <th>Category</th>
              <th>Description</th>
              <th>Party</th>
              <th>Book / Method</th>
              <th>Source</th>
              <th>Amount</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse($transactions as $t)
              <tr data-type="{{ $t->type }}" data-book="{{ $t->book_type }}"
                  data-search="{{ strtolower($t->description . ' ' . $t->category . ' ' . ($t->party_name ?? '') . ' ' . ($t->reference_number ?? '')) }}">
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
                <td>
                  {{ $t->description }}
                  @if($t->reference_number)
                    <div style="font-size:10px;color:var(--text-dim);">Ref: {{ $t->reference_number }}</div>
                  @endif
                </td>
                <td>{{ $t->party_name ?? '—' }}</td>
                <td>{{ $t->book_type }} ({{ $t->payment_method ?? '—' }})</td>
                <td>
                  @if($t->is_manual)
                    <span style="font-size:11px;color:var(--purple);font-weight:600;">Manual</span>
                  @elseif($t->is_app_payment)
                    <span style="font-size:11px;color:var(--accent-2);font-weight:600;">Mobile App</span>
                  @else
                    <span style="font-size:11px;color:var(--text-dim);">System</span>
                  @endif
                </td>
                <td style="font-weight:700;color:{{ $t->type === 'INCOME' ? 'var(--green)' : ($t->type === 'EXPENSE' ? 'var(--red)' : 'var(--accent-2)') }};">
                  {{ $t->type === 'INCOME' ? '+' : ($t->type === 'EXPENSE' ? '−' : '⇄') }}₹{{ number_format($t->amount, 2) }}
                </td>
                <td>
                  @if($t->is_manual)
                    <div style="display:flex;gap:6px;">
                      <button type="button" class="btn bo bsm"
                              onclick='openEditTxn(@json($t))' title="Edit">
                        <i class="fas fa-edit"></i>
                      </button>
                      <form method="POST" action="{{ route('admin.balance-sheet.transactions.delete') }}"
                            onsubmit="return confirm('Delete this manual transaction?')">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="id" value="{{ $t->id }}">
                        <button type="submit" class="btn bo bsm" style="color:var(--red);" title="Delete">
                          <i class="fas fa-trash"></i>
                        </button>
                      </form>
                    </div>
                  @else
                    <span style="font-size:11px;color:var(--text-dim);">Synced</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="9" style="text-align:center;color:var(--text-dim);">No transactions found for this date range.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  {{-- ── MODAL: SET OPENING BALANCE ── --}}
  <div class="mo" id="openingBalanceM">
    <div class="md">
      <div class="mh">
        <h3>Set Opening Balance</h3>
        <button class="mc" onclick="cm('openingBalanceM')"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="{{ route('admin.balance-sheet.opening-balance') }}">
        @csrf
        <div class="fgrid">
          <div class="fg s2">
            <label>Period Name *</label>
            <input type="text" name="name" required placeholder="e.g. December 2026 or FY 2026-27"
                   value="{{ $period?->name ?? \Carbon\Carbon::parse($dateFrom)->format('F Y') }}">
          </div>
          <div class="fg">
            <label>Start Date *</label>
            <input type="date" name="start_date" required value="{{ $dateFrom }}">
          </div>
          <div class="fg">
            <label>End Date *</label>
            <input type="date" name="end_date" required value="{{ $dateTo }}">
          </div>
          <div class="fg">
            <label>Opening Cash Balance (₹) *</label>
            <input type="number" step="0.01" min="0" name="opening_cash" required value="{{ $openingCash }}">
          </div>
          <div class="fg">
            <label>Opening Bank Balance (₹) *</label>
            <input type="number" step="0.01" min="0" name="opening_bank" required value="{{ $openingBank }}">
          </div>
          <div class="fg s2">
            <label>Notes</label>
            <input type="text" name="notes" value="{{ $period?->notes ?? '' }}" placeholder="Optional remarks">
          </div>
        </div>
        <div class="mf">
          <button type="button" class="btn bo" onclick="cm('openingBalanceM')">Cancel</button>
          <button type="submit" class="btn bp">Save Opening Balance</button>
        </div>
      </form>
    </div>
  </div>

  {{-- ── MODAL: DIRECT TRANSACTION ENTRY ── --}}
  <div class="mo" id="addTxnM">
    <div class="md">
      <div class="mh">
        <h3>Direct Transaction Entry</h3>
        <button class="mc" onclick="cm('addTxnM')"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="{{ route('admin.balance-sheet.transactions.store') }}">
        @csrf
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
        <div class="mf">
          <button type="button" class="btn bo" onclick="cm('addTxnM')">Cancel</button>
          <button type="submit" class="btn bp">Save Transaction</button>
        </div>
      </form>
    </div>
  </div>

  {{-- ── MODAL: EDIT MANUAL TRANSACTION ── --}}
  <div class="mo" id="editTxnM">
    <div class="md">
      <div class="mh">
        <h3>Edit Manual Transaction</h3>
        <button class="mc" onclick="cm('editTxnM')"><i class="fas fa-times"></i></button>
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
        <div class="mf">
          <button type="button" class="btn bo" onclick="cm('editTxnM')">Cancel</button>
          <button type="submit" class="btn bp">Update Transaction</button>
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

  function filterBsTable() {
    const type = document.getElementById('bsFilterType').value;
    const book = document.getElementById('bsFilterBook').value;
    const search = document.getElementById('bsSearch').value.toLowerCase().trim();

    document.querySelectorAll('#bsTxnTable tbody tr[data-type]').forEach(tr => {
      const matchType = !type || tr.dataset.type === type;
      const matchBook = !book || tr.dataset.book === book;
      const matchSearch = !search || tr.dataset.search.includes(search);
      tr.style.display = (matchType && matchBook && matchSearch) ? '' : 'none';
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    onTxnTypeChange('add');
  });
</script>
@endsection
