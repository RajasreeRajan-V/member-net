@extends('layouts.admin')
@section('title', 'Balance Sheet')
@section('page_title', 'Balance Sheet Management')

@section('content')
  @php
    $overallProfit = $overallIncome - $overallExpense;
    $isOverallProfit = $overallProfit >= 0;
  @endphp

  {{-- ── OVERALL CONSOLIDATED BALANCE SHEET CARD ── --}}
  <div class="card" style="margin-bottom:18px;">
    <div class="ch" style="flex-wrap:wrap;gap:10px;">
      <div class="ct"><i class="fas fa-balance-scale"></i> Overall Consolidated Balance Sheet (All Units)</div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <form method="POST" action="{{ route('admin.balance-sheet.sync') }}" style="display:inline;">
          @csrf
          <button type="submit" class="btn bo bsm">
            <i class="fas fa-sync-alt"></i> Sync App Payments
          </button>
        </form>
        <a href="{{ route('admin.balance-sheet.overall') }}" class="btn bp bsm">
          <i class="fas fa-chart-pie"></i> Open Overall Balance Sheet
        </a>
      </div>
    </div>

    <div class="sg" style="padding:14px 18px;margin-bottom:0;">
      <div class="sc">
        <div class="st">
          <div class="si" style="background:rgba(52,211,153,0.15);color:var(--green);"><i class="fas fa-arrow-trend-up"></i></div>
          <span class="str" style="background:rgba(52,211,153,0.15);color:var(--green);">Income</span>
        </div>
        <div class="sv" style="color:var(--green);">₹{{ number_format($overallIncome, 2) }}</div>
        <div class="sl2">Total Income (All Units)</div>
      </div>

      <div class="sc">
        <div class="st">
          <div class="si" style="background:rgba(248,113,113,0.15);color:var(--red);"><i class="fas fa-arrow-trend-down"></i></div>
          <span class="str" style="background:rgba(248,113,113,0.15);color:var(--red);">Expenses</span>
        </div>
        <div class="sv" style="color:var(--red);">₹{{ number_format($overallExpense, 2) }}</div>
        <div class="sl2">Total Expenses (All Units)</div>
      </div>

      <div class="sc" style="{{ !$isOverallProfit ? 'border:1.5px solid rgba(239,68,68,0.55);background:rgba(239,68,68,0.08);' : '' }}">
        <div class="st">
          <div class="si" style="background:{{ $isOverallProfit ? 'rgba(52,211,153,0.15)' : 'rgba(239,68,68,0.22)' }};color:{{ $isOverallProfit ? 'var(--green)' : 'var(--red)' }};">
            <i class="fas fa-chart-line"></i>
          </div>
          <span class="str" style="background:{{ $isOverallProfit ? 'rgba(52,211,153,0.15)' : '#ef4444' }};color:{{ $isOverallProfit ? 'var(--green)' : '#fff' }};font-weight:700;">
            {{ $isOverallProfit ? 'Profit' : 'NET LOSS' }}
          </span>
        </div>
        <div class="sv" style="color:{{ $isOverallProfit ? 'var(--green)' : 'var(--red)' }};">
          {{ $isOverallProfit ? '+' : '-' }}₹{{ number_format(abs($overallProfit), 2) }}
        </div>
        <div class="sl2">Consolidated Net P&amp;L ({{ $overallCount }} entries)</div>
      </div>
    </div>
  </div>

  {{-- ── UNIT-WISE BALANCE SHEETS TABLE ── --}}
  <div class="card">
    <div class="ch" style="flex-wrap:wrap;gap:10px;">
      <div class="ct"><i class="fas fa-building"></i> Unit-wise Balance Sheets ({{ $unitSummaries->count() }})</div>
      <div style="display:flex;gap:8px;align-items:center;">
        <span id="unitBsPageInfo" style="font-size:12px;color:var(--text-dim);margin-right:4px;"></span>
        <input type="text" id="unitBsSearch" placeholder="Search unit or district..."
               oninput="filterUnitBsTable()"
               style="padding:6px 10px;border-radius:6px;border:1px solid var(--border);font-size:12px;min-width:220px;">
      </div>
    </div>

    <div class="tw">
      <table id="unitBsTable">
        <thead>
          <tr>
            <th>Unit</th>
            <th>District</th>
            <th style="text-align:right;">Total Income</th>
            <th style="text-align:right;">Total Expenses</th>
            <th style="text-align:right;">Profit / Loss</th>
            <th style="text-align:right;">Entries</th>
            <th style="text-align:right;">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($unitSummaries as $row)
            @php
              $u = $row['unit'];
              $pl = $row['profit_loss'];
              $isLoss = $pl < 0;
              $isProf = $pl >= 0;
            @endphp
            <tr data-search="{{ strtolower($u->name . ' ' . $u->formatted_id . ' ' . ($u->district?->name ?? '')) }}"
                style="cursor:pointer;{{ $isLoss ? 'background:rgba(239,68,68,0.14);' : '' }}"
                onclick="window.location='{{ route('admin.balance-sheet.unit', $u) }}'">
              <td style="{{ $isLoss ? 'border-left:4px solid #ef4444;' : '' }}">
                <strong>{{ $u->name }}</strong>
                <div style="font-size:11px;color:var(--text-dim);">{{ $u->formatted_id }}</div>
              </td>
              <td>{{ $u->district?->name ?? '—' }}</td>
              <td style="text-align:right;color:var(--green);font-weight:600;">₹{{ number_format($row['total_income'], 2) }}</td>
              <td style="text-align:right;color:var(--red);font-weight:600;">₹{{ number_format($row['total_expenses'], 2) }}</td>
              <td style="text-align:right;font-weight:700;color:{{ $isLoss ? 'var(--red)' : 'var(--green)' }};">
                {{ $pl == 0 ? '₹0.00' : (($isProf ? '+' : '-') . '₹' . number_format(abs($pl), 2)) }}
                @if($isLoss)
                  <span style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:700;background:#ef4444;color:#fff;margin-left:6px;">
                    <i class="fas fa-exclamation-triangle"></i> LOSS
                  </span>
                @endif
              </td>
              <td style="text-align:right;">{{ $row['entries_count'] }}</td>
              <td style="text-align:right;" onclick="event.stopPropagation();">
                <div style="display:inline-flex;gap:6px;">
                  <a href="{{ route('admin.balance-sheet.unit', $u) }}" class="btn bo bsm">
                    <i class="fas fa-balance-scale"></i> Balance Sheet
                  </a>
                  <a href="{{ route('admin.audit-report.unit', $u) }}" class="btn bp bsm">
                    <i class="fas fa-file-signature"></i> Audit Report
                  </a>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" style="text-align:center;color:var(--text-dim);">No units found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div id="unitBsPaginationBar" style="padding:12px 18px;border-top:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
      <div id="unitBsShowingText" style="font-size:12px;color:var(--text-dim);"></div>
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <select id="unitBsPerPage" onchange="unitBsCurrentPage=1;renderUnitBsPagination();" style="padding:4px 8px;border-radius:6px;border:1px solid var(--border);font-size:12px;">
          <option value="10" selected>10 / page</option>
          <option value="15">15 / page</option>
          <option value="25">25 / page</option>
          <option value="50">50 / page</option>
        </select>
        <div id="unitBsPageButtons" style="display:flex;gap:4px;align-items:center;flex-wrap:wrap;"></div>
      </div>
    </div>
  </div>
@endsection

@section('scripts')
<script>
  let unitBsCurrentPage = 1;

  function filterUnitBsTable() {
    unitBsCurrentPage = 1;
    renderUnitBsPagination();
  }

  function goToUnitBsPage(page) {
    unitBsCurrentPage = page;
    renderUnitBsPagination();
  }

  function renderUnitBsPagination() {
    const q = document.getElementById('unitBsSearch').value.toLowerCase().trim();
    const perPage = parseInt(document.getElementById('unitBsPerPage').value, 10) || 10;

    const allRows = Array.from(document.querySelectorAll('#unitBsTable tbody tr[data-search]'));
    const matchingRows = [];

    allRows.forEach(tr => {
      tr.style.display = 'none';
      if (!q || tr.dataset.search.includes(q)) {
        matchingRows.push(tr);
      }
    });

    const total = matchingRows.length;
    const totalPages = Math.max(1, Math.ceil(total / perPage));
    if (unitBsCurrentPage > totalPages) unitBsCurrentPage = totalPages;
    if (unitBsCurrentPage < 1) unitBsCurrentPage = 1;

    const startIdx = (unitBsCurrentPage - 1) * perPage;
    const endIdx = Math.min(startIdx + perPage, total);

    for (let i = startIdx; i < endIdx; i++) {
      matchingRows[i].style.display = '';
    }

    const pageInfo = document.getElementById('unitBsPageInfo');
    const showingText = document.getElementById('unitBsShowingText');
    const buttonsWrap = document.getElementById('unitBsPageButtons');

    if (total === 0) {
      pageInfo.textContent = 'Page 0 of 0';
      showingText.textContent = 'Showing 0 units';
      buttonsWrap.innerHTML = '';
      return;
    }

    pageInfo.textContent = `Page ${unitBsCurrentPage} of ${totalPages}`;
    showingText.textContent = `Showing ${startIdx + 1}–${endIdx} of ${total} units`;

    let html = `<button type="button" class="btn bo bsm" ${unitBsCurrentPage === 1 ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : `onclick="goToUnitBsPage(${unitBsCurrentPage - 1})"`}>Prev</button>`;

    const pages = [];
    for (let p = 1; p <= totalPages; p++) {
      if (p === 1 || p === totalPages || Math.abs(p - unitBsCurrentPage) <= 1) {
        pages.push(p);
      } else if (pages[pages.length - 1] !== '...') {
        pages.push('...');
      }
    }

    pages.forEach(p => {
      if (p === '...') {
        html += `<span style="padding:0 4px;color:var(--text-dim);font-size:12px;">…</span>`;
      } else {
        const cls = p === unitBsCurrentPage ? 'bp' : 'bo';
        html += `<button type="button" class="btn ${cls} bsm" onclick="goToUnitBsPage(${p})">${p}</button>`;
      }
    });

    html += `<button type="button" class="btn bo bsm" ${unitBsCurrentPage === totalPages ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : `onclick="goToUnitBsPage(${unitBsCurrentPage + 1})"`}>Next</button>`;
    buttonsWrap.innerHTML = html;
  }

  document.addEventListener('DOMContentLoaded', renderUnitBsPagination);
</script>
@endsection
