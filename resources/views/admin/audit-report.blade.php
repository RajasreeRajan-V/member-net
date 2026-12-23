@extends('layouts.admin')
@section('title', $unit ? ($unit->name . ' — Audit Report') : 'Audit Report')
@section('page_title', $unit ? ($unit->name . ' — Audit Report') : 'Financial Audit Report')

@section('content')
  <style>
    .ar-grid-2 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
      gap: 16px;
      margin-bottom: 18px;
    }
    .ar-grid-2 > .card {
      min-width: 0;
      margin-bottom: 0;
    }
    .tw table.ar-compact {
      min-width: 0 !important;
      width: 100%;
    }
    table.ar-table tfoot td {
      padding: 11px 13px;
      font-size: 12px;
      color: var(--text);
      border-top: 1px solid var(--border);
      vertical-align: middle;
      white-space: nowrap;
    }
    .ar-num {
      text-align: right !important;
    }
  </style>

  {{-- ── HEADER & FILTER BAR ── --}}
  <div class="card" style="margin-bottom:18px;">
    <div class="ch" style="flex-wrap:wrap;gap:10px;">
      <div class="ct">
        <i class="fas fa-file-signature"></i>
        {{ $unit ? ($unit->name . ' (' . $unit->formatted_id . ') — Audit Report') : 'Overall Consolidated Audit Report (All Units)' }}
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <a class="btn bo bsm" href="{{ $unit ? route('admin.balance-sheet.unit', $unit) : route('admin.balance-sheet.overall') }}">
          <i class="fas fa-balance-scale"></i> View Balance Sheet
        </a>
        <a class="btn bo bsm" href="{{ route('admin.audit-report.export.csv', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'unit_id' => $unit?->id]) }}">
          <i class="fas fa-file-csv"></i> Export CSV
        </a>
        <a class="btn bp bsm" href="{{ route('admin.audit-report.export.pdf', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'unit_id' => $unit?->id]) }}">
          <i class="fas fa-file-pdf"></i> Export Audit PDF
        </a>
      </div>
    </div>

    <form method="GET" action="{{ route('admin.audit-report') }}" style="padding:14px 18px;display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
      <div class="fg" style="margin:0;min-width:210px;flex:1;">
        <label>Audit Scope (Unit)</label>
        <select name="unit_id">
          <option value="">All Units (Consolidated)</option>
          @foreach($units as $u)
            <option value="{{ $u->id }}" {{ ($unit?->id === $u->id) ? 'selected' : '' }}>
              {{ $u->name }} ({{ $u->formatted_id }})
            </option>
          @endforeach
        </select>
      </div>
      <div class="fg" style="margin:0;min-width:150px;">
        <label>From Date</label>
        <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}">
      </div>
      <div class="fg" style="margin:0;min-width:150px;">
        <label>To Date</label>
        <input type="date" name="date_to" value="{{ $dateTo ?? '' }}">
      </div>
      <button type="submit" class="btn bp bsm" style="height:36px;">
        <i class="fas fa-filter"></i> Generate Audit
      </button>
      <a href="{{ route('admin.audit-report') }}" class="btn bo bsm" style="height:36px;display:inline-flex;align-items:center;">
        <i class="fas fa-times"></i> Clear
      </a>
    </form>
  </div>

  {{-- ── KPI SUMMARY ROW ── --}}
  <div class="sg">
    <div class="sc">
      <div class="st">
        <div class="si" style="background:rgba(52,211,153,0.15);color:var(--green);"><i class="fas fa-arrow-trend-up"></i></div>
        <span class="str" style="background:rgba(52,211,153,0.15);color:var(--green);">Audited Income</span>
      </div>
      <div class="sv" style="color:var(--green);">₹{{ number_format($totalIncome, 2) }}</div>
      <div class="sl2">{{ $incomeTxns->count() }} verified receipt(s)</div>
    </div>

    <div class="sc">
      <div class="st">
        <div class="si" style="background:rgba(248,113,113,0.15);color:var(--red);"><i class="fas fa-arrow-trend-down"></i></div>
        <span class="str" style="background:rgba(248,113,113,0.15);color:var(--red);">Audited Expenses</span>
      </div>
      <div class="sv" style="color:var(--red);">₹{{ number_format($totalExpenses, 2) }}</div>
      <div class="sl2">{{ $expenseTxns->count() }} paid voucher(s)</div>
    </div>

    <div class="sc" style="{{ !$isProfit ? 'border:1.5px solid rgba(239,68,68,0.55);background:rgba(239,68,68,0.08);' : '' }}">
      <div class="st">
        <div class="si" style="background:{{ $isProfit ? 'rgba(52,211,153,0.15)' : 'rgba(239,68,68,0.22)' }};color:{{ $isProfit ? 'var(--green)' : 'var(--red)' }};">
          <i class="fas fa-chart-line"></i>
        </div>
        <span class="str" style="background:{{ $isProfit ? 'rgba(52,211,153,0.15)' : '#ef4444' }};color:{{ $isProfit ? 'var(--green)' : '#fff' }};font-weight:700;">
          {{ $isProfit ? 'Net Surplus' : 'NET LOSS' }}
        </span>
      </div>
      <div class="sv" style="color:{{ $isProfit ? 'var(--green)' : 'var(--red)' }};">
        {{ $isProfit ? '+' : '-' }}₹{{ number_format(abs($netProfitLoss), 2) }}
      </div>
      <div class="sl2">Closing Balance: ₹{{ number_format($totalClosing, 2) }}</div>
    </div>

    <div class="sc">
      <div class="st">
        <div class="si" style="background:rgba(79,142,247,0.15);color:var(--accent-2);"><i class="fas fa-shield-alt"></i></div>
        <span class="str" style="background:rgba(79,142,247,0.15);color:var(--accent-2);">Compliance</span>
      </div>
      <div class="sv" style="color:var(--accent-2);">{{ $auditSummaryCounts['pass'] }} / {{ count($auditChecks) }}</div>
      <div class="sl2">
        {{ $auditSummaryCounts['pass'] }} Pass · {{ $auditSummaryCounts['warn'] }} Warnings · {{ $auditSummaryCounts['fail'] }} Failed
      </div>
    </div>
  </div>

  {{-- ── AUTOMATED AUDIT VERIFICATION CHECKS ── --}}
  <div class="card">
    <div class="ch">
      <div class="ct"><i class="fas fa-clipboard-check"></i> Audit Verification &amp; Compliance Checks</div>
      <span style="font-size:12px;color:var(--text-dim);">
        Period: {{ ($dateFrom || $dateTo) ? (($dateFrom ?: 'Start') . ' to ' . ($dateTo ?: 'Present')) : 'All Time' }}
      </span>
    </div>
    <div class="tw">
      <table class="ar-table ar-compact">
        <thead>
          <tr>
            <th>Audit Criterion</th>
            <th>Status</th>
            <th>Verification Finding</th>
          </tr>
        </thead>
        <tbody>
          @foreach($auditChecks as $chk)
            <tr>
              <td><strong>{{ $chk['title'] }}</strong></td>
              <td>
                @if($chk['status'] === 'PASS')
                  <span class="badge" style="background:rgba(52,211,153,0.18);color:var(--green);">PASS</span>
                @elseif($chk['status'] === 'WARN')
                  <span class="badge" style="background:rgba(245,158,11,0.18);color:#d97706;">WARNING</span>
                @else
                  <span class="badge" style="background:#ef4444;color:#fff;">FAIL</span>
                @endif
              </td>
              <td style="white-space:normal;">{{ $chk['detail'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  {{-- ── RECONCILIATION & SOURCE BREAKDOWN ── --}}
  <div class="ar-grid-2">
    {{-- CASH & BANK RECONCILIATION --}}
    <div class="card">
      <div class="ch">
        <div class="ct"><i class="fas fa-book"></i> Cash &amp; Bank Reconciliation</div>
      </div>
      <div class="tw">
        <table class="ar-table ar-compact">
          <thead>
            <tr>
              <th>Book</th>
              <th class="ar-num">Opening</th>
              <th class="ar-num">Inflow (+)</th>
              <th class="ar-num">Outflow (−)</th>
              <th class="ar-num">Closing</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><strong>Cash Book</strong></td>
              <td class="ar-num">₹{{ number_format($openingCash, 2) }}</td>
              <td class="ar-num" style="color:var(--green);">+₹{{ number_format($cashReceipts, 2) }}</td>
              <td class="ar-num" style="color:var(--red);">−₹{{ number_format($cashPayments, 2) }}</td>
              <td class="ar-num" style="font-weight:700;color:{{ $closingCash < 0 ? 'var(--red)' : 'var(--text)' }};">₹{{ number_format($closingCash, 2) }}</td>
            </tr>
            <tr>
              <td><strong>Bank Book</strong></td>
              <td class="ar-num">₹{{ number_format($openingBank, 2) }}</td>
              <td class="ar-num" style="color:var(--green);">+₹{{ number_format($bankDeposits, 2) }}</td>
              <td class="ar-num" style="color:var(--red);">−₹{{ number_format($bankWithdrawals, 2) }}</td>
              <td class="ar-num" style="font-weight:700;color:{{ $closingBank < 0 ? 'var(--red)' : 'var(--text)' }};">₹{{ number_format($closingBank, 2) }}</td>
            </tr>
          </tbody>
          <tfoot>
            <tr style="background:rgba(79,142,247,0.06);font-weight:700;">
              <td>Combined</td>
              <td class="ar-num">₹{{ number_format($totalOpening, 2) }}</td>
              <td class="ar-num" style="color:var(--green);">+₹{{ number_format($cashReceipts + $bankDeposits, 2) }}</td>
              <td class="ar-num" style="color:var(--red);">−₹{{ number_format($cashPayments + $bankWithdrawals, 2) }}</td>
              <td class="ar-num">₹{{ number_format($totalClosing, 2) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

    {{-- SOURCE & AUDIT TRAIL BREAKDOWN --}}
    <div class="card">
      <div class="ch">
        <div class="ct"><i class="fas fa-sitemap"></i> Audit Trail by Source</div>
      </div>
      <div class="tw">
        <table class="ar-table ar-compact">
          <thead>
            <tr>
              <th>Record Source</th>
              <th class="ar-num">Entries</th>
              <th class="ar-num">Volume</th>
            </tr>
          </thead>
          <tbody>
            @foreach($sourceBreakdown as $src)
              <tr>
                <td><strong>{{ $src['label'] }}</strong></td>
                <td class="ar-num">{{ $src['count'] }}</td>
                <td class="ar-num" style="font-weight:600;">₹{{ number_format($src['amount'], 2) }}</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr style="background:rgba(79,142,247,0.06);font-weight:700;">
              <td>Total Audited Entries</td>
              <td class="ar-num">{{ $transactions->count() }}</td>
              <td class="ar-num">₹{{ number_format((float) $transactions->sum('amount'), 2) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

  {{-- ── INCOME & EXPENSE SCHEDULES ── --}}
  <div class="ar-grid-2">
    <div class="card">
      <div class="ch">
        <div class="ct"><i class="fas fa-arrow-down" style="color:var(--green);"></i> Schedule A: Income Breakdown</div>
        <span style="font-size:12px;font-weight:700;color:var(--green);">₹{{ number_format($totalIncome, 2) }}</span>
      </div>
      <div class="tw">
        <table class="ar-table ar-compact">
          <thead>
            <tr>
              <th>Income Category</th>
              <th class="ar-num">Txns</th>
              <th class="ar-num">Amount</th>
            </tr>
          </thead>
          <tbody>
            @forelse($incomeByCategory as $row)
              <tr>
                <td><strong>{{ $row['category'] }}</strong></td>
                <td class="ar-num">{{ $row['count'] }}</td>
                <td class="ar-num" style="color:var(--green);font-weight:600;">₹{{ number_format($row['total'], 2) }}</td>
              </tr>
            @empty
              <tr><td colspan="3" style="text-align:center;color:var(--text-dim);">No income recorded.</td></tr>
            @endforelse
          </tbody>
          <tfoot>
            <tr style="background:rgba(52,211,153,0.08);font-weight:700;">
              <td>Total Income</td>
              <td class="ar-num">{{ $incomeTxns->count() }}</td>
              <td class="ar-num" style="color:var(--green);">₹{{ number_format($totalIncome, 2) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="ch">
        <div class="ct"><i class="fas fa-arrow-up" style="color:var(--red);"></i> Schedule B: Expense Breakdown</div>
        <span style="font-size:12px;font-weight:700;color:var(--red);">₹{{ number_format($totalExpenses, 2) }}</span>
      </div>
      <div class="tw">
        <table class="ar-table ar-compact">
          <thead>
            <tr>
              <th>Expense Category</th>
              <th class="ar-num">Entries</th>
              <th class="ar-num">Amount</th>
            </tr>
          </thead>
          <tbody>
            @forelse($expenseByCategory as $row)
              <tr>
                <td><strong>{{ $row['category'] }}</strong></td>
                <td class="ar-num">{{ $row['count'] }}</td>
                <td class="ar-num" style="color:var(--red);font-weight:600;">₹{{ number_format($row['total'], 2) }}</td>
              </tr>
            @empty
              <tr><td colspan="3" style="text-align:center;color:var(--text-dim);">No expenses recorded.</td></tr>
            @endforelse
          </tbody>
          <tfoot>
            <tr style="background:rgba(248,113,113,0.08);font-weight:700;">
              <td>Total Expenses</td>
              <td class="ar-num">{{ $expenseTxns->count() }}</td>
              <td class="ar-num" style="color:var(--red);">₹{{ number_format($totalExpenses, 2) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

  {{-- ── UNIT-WISE AUDIT SUMMARY (ONLY WHEN VIEWING CONSOLIDATED) ── --}}
  @if(!$unit && $unitSummaries->isNotEmpty())
    <div class="card">
      <div class="ch" style="flex-wrap:wrap;gap:10px;">
        <div class="ct"><i class="fas fa-building"></i> Unit-wise Audit Summary ({{ $unitSummaries->count() }})</div>
        <div style="display:flex;gap:8px;align-items:center;">
          <span id="arUnitPageInfo" style="font-size:12px;color:var(--text-dim);margin-right:4px;"></span>
          <input type="text" id="arUnitSearch" placeholder="Search unit or district..."
                 oninput="filterArUnitTable()"
                 style="padding:5px 10px;border-radius:6px;border:1px solid var(--border);font-size:12px;min-width:200px;">
        </div>
      </div>
      <div class="tw">
        <table id="arUnitTable">
          <thead>
            <tr>
              <th>Unit</th>
              <th>District</th>
              <th class="ar-num">Income</th>
              <th class="ar-num">Expenses</th>
              <th class="ar-num">Net Surplus / Loss</th>
              <th class="ar-num">Entries</th>
              <th class="ar-num">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($unitSummaries as $row)
              @php
                $u = $row['unit'];
                $pl = $row['profit_loss'];
                $isLoss = $pl < 0;
              @endphp
              <tr data-search="{{ strtolower($u->name . ' ' . $u->formatted_id . ' ' . ($u->district?->name ?? '')) }}"
                  style="{{ $isLoss ? 'background:rgba(239,68,68,0.12);' : '' }}">
                <td style="{{ $isLoss ? 'border-left:4px solid #ef4444;' : '' }}">
                  <strong>{{ $u->name }}</strong>
                  <div style="font-size:11px;color:var(--text-dim);">{{ $u->formatted_id }}</div>
                </td>
                <td>{{ $u->district?->name ?? '—' }}</td>
                <td class="ar-num" style="color:var(--green);font-weight:600;">₹{{ number_format($row['total_income'], 2) }}</td>
                <td class="ar-num" style="color:var(--red);font-weight:600;">₹{{ number_format($row['total_expenses'], 2) }}</td>
                <td class="ar-num" style="font-weight:700;color:{{ $isLoss ? 'var(--red)' : 'var(--green)' }};">
                  {{ $pl == 0 ? '₹0.00' : (($pl >= 0 ? '+' : '-') . '₹' . number_format(abs($pl), 2)) }}
                  @if($isLoss)
                    <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 7px;border-radius:999px;font-size:10px;font-weight:700;background:#ef4444;color:#fff;margin-left:6px;">LOSS</span>
                  @endif
                </td>
                <td class="ar-num">{{ $row['entries_count'] }}</td>
                <td class="ar-num">
                  <div style="display:inline-flex;gap:6px;">
                    <a href="{{ route('admin.audit-report.unit', $u) }}" class="btn bp bsm">
                      <i class="fas fa-file-signature"></i> Audit
                    </a>
                    <a href="{{ route('admin.balance-sheet.unit', $u) }}" class="btn bo bsm">
                      <i class="fas fa-balance-scale"></i> Balance Sheet
                    </a>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div id="arUnitPaginationBar" style="padding:12px 18px;border-top:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div id="arUnitShowingText" style="font-size:12px;color:var(--text-dim);"></div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <select id="arUnitPerPage" onchange="arUnitCurrentPage=1;renderArUnitPagination();" style="padding:4px 8px;border-radius:6px;border:1px solid var(--border);font-size:12px;">
            <option value="10" selected>10 / page</option>
            <option value="15">15 / page</option>
            <option value="25">25 / page</option>
            <option value="50">50 / page</option>
          </select>
          <div id="arUnitPageButtons" style="display:flex;gap:4px;align-items:center;flex-wrap:wrap;"></div>
        </div>
      </div>
    </div>
  @endif
@endsection

@section('scripts')
@if(!$unit && $unitSummaries->isNotEmpty())
<script>
  let arUnitCurrentPage = 1;

  function filterArUnitTable() {
    arUnitCurrentPage = 1;
    renderArUnitPagination();
  }

  function goToArUnitPage(page) {
    arUnitCurrentPage = page;
    renderArUnitPagination();
  }

  function renderArUnitPagination() {
    const q = document.getElementById('arUnitSearch').value.toLowerCase().trim();
    const perPage = parseInt(document.getElementById('arUnitPerPage').value, 10) || 10;

    const allRows = Array.from(document.querySelectorAll('#arUnitTable tbody tr[data-search]'));
    const matchingRows = [];

    allRows.forEach(tr => {
      tr.style.display = 'none';
      if (!q || tr.dataset.search.includes(q)) {
        matchingRows.push(tr);
      }
    });

    const total = matchingRows.length;
    const totalPages = Math.max(1, Math.ceil(total / perPage));
    if (arUnitCurrentPage > totalPages) arUnitCurrentPage = totalPages;
    if (arUnitCurrentPage < 1) arUnitCurrentPage = 1;

    const startIdx = (arUnitCurrentPage - 1) * perPage;
    const endIdx = Math.min(startIdx + perPage, total);

    for (let i = startIdx; i < endIdx; i++) {
      matchingRows[i].style.display = '';
    }

    const pageInfo = document.getElementById('arUnitPageInfo');
    const showingText = document.getElementById('arUnitShowingText');
    const buttonsWrap = document.getElementById('arUnitPageButtons');

    if (total === 0) {
      pageInfo.textContent = 'Page 0 of 0';
      showingText.textContent = 'Showing 0 units';
      buttonsWrap.innerHTML = '';
      return;
    }

    pageInfo.textContent = `Page ${arUnitCurrentPage} of ${totalPages}`;
    showingText.textContent = `Showing ${startIdx + 1}–${endIdx} of ${total} units`;

    let html = `<button type="button" class="btn bo bsm" ${arUnitCurrentPage === 1 ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : `onclick="goToArUnitPage(${arUnitCurrentPage - 1})"`}>Prev</button>`;

    const pages = [];
    for (let p = 1; p <= totalPages; p++) {
      if (p === 1 || p === totalPages || Math.abs(p - arUnitCurrentPage) <= 1) {
        pages.push(p);
      } else if (pages[pages.length - 1] !== '...') {
        pages.push('...');
      }
    }

    pages.forEach(p => {
      if (p === '...') {
        html += `<span style="padding:0 4px;color:var(--text-dim);font-size:12px;">…</span>`;
      } else {
        const cls = p === arUnitCurrentPage ? 'bp' : 'bo';
        html += `<button type="button" class="btn ${cls} bsm" onclick="goToArUnitPage(${p})">${p}</button>`;
      }
    });

    html += `<button type="button" class="btn bo bsm" ${arUnitCurrentPage === totalPages ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : `onclick="goToArUnitPage(${arUnitCurrentPage + 1})"`}>Next</button>`;
    buttonsWrap.innerHTML = html;
  }

  document.addEventListener('DOMContentLoaded', renderArUnitPagination);
</script>
@endif
@endsection
