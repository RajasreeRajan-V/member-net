@extends('layouts.admin')
@section('title', 'Scheme Dues')
@section('page_title', $scheme->title . ' — Member Dues')

@section('content')

@php
  $totalDuesCount   = $dues->count();
  $paidDuesCount    = $dues->where('status', 'PAID')->count();
  $pendingDuesCount = $dues->whereIn('status', ['DUE', 'OVERDUE'])->count();
  $paidTotalAmount  = $dues->where('status', 'PAID')->sum('amount');
  $pendingTotalAmt  = $dues->whereIn('status', ['DUE', 'OVERDUE'])->sum('amount');
@endphp

{{-- ── KPI SUMMARY CARDS ── --}}
<div class="sg">
  <div class="sc" style="--ca:var(--accent);">
    <div class="st">
      <div class="si" style="background:rgba(79,142,247,0.15)">
        <i class="fas fa-users" style="color:var(--accent)"></i>
      </div>
      <span class="str tu">● Enrolled</span>
    </div>
    <div class="sv">{{ $memberSummaries->count() }}</div>
    <div class="sl2">Enrolled Members</div>
  </div>

  <div class="sc" style="--ca:#22d3ee;">
    <div class="st">
      <div class="si" style="background:rgba(34,211,238,0.15)">
        <i class="fas fa-receipt" style="color:#22d3ee"></i>
      </div>
      <span class="str tn">● Generated</span>
    </div>
    <div class="sv">{{ $totalDuesCount }}</div>
    <div class="sl2">Total Dues Generated</div>
  </div>

  <div class="sc" style="--ca:var(--green);">
    <div class="st">
      <div class="si" style="background:rgba(52,211,153,0.15)">
        <i class="fas fa-check-circle" style="color:var(--green)"></i>
      </div>
      <span class="str" style="background:rgba(52,211,153,0.15);color:var(--green);">● {{ $paidDuesCount }} Paid</span>
    </div>
    <div class="sv">₹{{ number_format($paidTotalAmount, 2) }}</div>
    <div class="sl2">Total Collected</div>
  </div>

  <div class="sc" style="--ca:var(--orange);">
    <div class="st">
      <div class="si" style="background:rgba(251,146,60,0.15)">
        <i class="fas fa-clock" style="color:var(--orange)"></i>
      </div>
      <span class="str" style="background:rgba(251,146,60,0.15);color:var(--orange);">● {{ $pendingDuesCount }} Pending</span>
    </div>
    <div class="sv">₹{{ number_format($pendingTotalAmt, 2) }}</div>
    <div class="sl2">Pending / Overdue</div>
  </div>
</div>

<div class="card">
  <div class="ch" style="flex-wrap:wrap;gap:10px;">
    <div class="ct">
      <i class="fas fa-piggy-bank"></i> {{ $scheme->title }} — ₹{{ number_format($scheme->amount, 2) }}/month ({{ $scheme->duration_months }} months)
    </div>
    <a href="{{ route('admin.schemes') }}" class="btn bo bsm">
      <i class="fas fa-arrow-left"></i> Back to Schemes
    </a>
  </div>

  @if(session('success'))
    <div style="margin:12px 18px 0;padding:10px 14px;border-radius:8px;background:rgba(52,211,153,0.1);border:1px solid var(--green,#10b981);color:var(--green,#10b981);font-size:12px;">
      <i class="fas fa-check-circle" style="margin-right:6px;"></i>{{ session('success') }}
    </div>
  @endif

  @if(session('error'))
    <div style="margin:12px 18px 0;padding:10px 14px;border-radius:8px;background:rgba(248,113,113,0.1);border:1px solid var(--red,#ef4444);color:var(--red,#ef4444);font-size:12px;">
      <i class="fas fa-exclamation-circle" style="margin-right:6px;"></i>{{ session('error') }}
    </div>
  @endif

  {{-- ── VIEW TABS & FILTERS ── --}}
  <div style="padding:12px 18px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <button type="button" id="tabBtnDues" class="btn bp bsm" onclick="switchSchemeTab('dues')">
        <i class="fas fa-list-ul"></i> All Generated Dues ({{ $totalDuesCount }})
      </button>
      <button type="button" id="tabBtnMembers" class="btn bo bsm" onclick="switchSchemeTab('members')">
        <i class="fas fa-users"></i> Enrolled Members ({{ $memberSummaries->count() }})
      </button>
    </div>

    <div id="duesFilterControls" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      <input type="text" id="filterSearch" placeholder="Search member..." oninput="applyDuesFilter()"
             style="height:32px;font-size:12px;min-width:170px;">
      <select id="filterType" onchange="applyDuesFilter()" style="height:32px;font-size:12px;">
        <option value="">All Types</option>
        <option value="registered">Registered</option>
        <option value="third-party">Third-Party</option>
      </select>
      <select id="filterStatus" onchange="applyDuesFilter()" style="height:32px;font-size:12px;">
        <option value="">All Statuses</option>
        <option value="DUE">DUE</option>
        <option value="OVERDUE">OVERDUE</option>
        <option value="PAID">PAID</option>
      </select>
    </div>
  </div>

  {{-- ── TAB 1: ALL GENERATED DUES ── --}}
  <div id="tabPanelDues" class="tw">
    <table style="min-width: 880px;">
      <thead>
        <tr>
          <th>Member <span style="font-weight:400;font-size:10px;color:var(--text-dim);">(click name for details)</span></th>
          <th>Type</th>
          <th>Unit</th>
          <th>Month</th>
          <th>Amount</th>
          <th>Status</th>
          <th>Payment Details</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="duesTableBody">
        @forelse ($dues as $due)
          @php
            $isTp = !empty($due->third_party_member_id);
            $payerId = $isTp ? $due->third_party_member_id : $due->member_profile_id;
            $payerType = $isTp ? 'third-party' : 'registered';
            $payerName = $isTp ? ($due->thirdPartyMember->name ?? '—') : ($due->memberProfile->user->name ?? '—');
            $payerSubtitle = $isTp
                ? (($due->thirdPartyMember->phone ?? '') . ($due->thirdPartyMember->organization ? ' • ' . $due->thirdPartyMember->organization : ''))
                : ($due->memberProfile->user->email ?? $due->memberProfile->user->phone ?? '');
            $payerUnit = $isTp ? ($due->thirdPartyMember->unit->name ?? '—') : ($due->memberProfile->unit->name ?? '—');
            $memberDetailUrl = $payerId ? route('admin.schemes.member-dues', ['id' => $scheme->id, 'type' => $payerType, 'memberId' => $payerId]) : '#';
          @endphp
          <tr class="due-row"
              data-name="{{ strtolower($payerName . ' ' . $payerSubtitle . ' ' . $payerUnit) }}"
              data-type="{{ $payerType }}"
              data-status="{{ $due->status }}">
            <td>
              <div class="mc2">
                <div class="av2" style="background:{{ $isTp ? 'rgba(245,158,11,0.2)' : 'rgba(79,142,247,0.2)' }};display:flex;align-items:center;justify-content:center;color:{{ $isTp ? '#F59E0B' : 'var(--accent-2)' }};font-weight:700;font-size:10px;">
                  {{ strtoupper(substr($payerName, 0, 2)) }}
                </div>
                <div>
                  <a href="{{ $memberDetailUrl }}"
                     class="mn"
                     title="View all generated dues for {{ $payerName }}"
                     style="font-weight:600;text-decoration:none;color:{{ $isTp ? '#F59E0B' : 'var(--accent)' }};display:inline-flex;align-items:center;gap:5px;"
                     onmouseover="this.style.textDecoration='underline'"
                     onmouseout="this.style.textDecoration='none'">
                    {{ $payerName }}
                    <i class="fas fa-arrow-up-right-from-square" style="font-size:9px;opacity:0.7;"></i>
                  </a>
                  <div class="me">{{ $payerSubtitle }}</div>
                </div>
              </div>
            </td>
            <td>
              @if($isTp)
                <span class="badge" style="background:rgba(245,158,11,0.15);color:#F59E0B;border:1px solid rgba(245,158,11,0.3);font-size:10px;padding:2px 8px;">Third-Party</span>
              @else
                <span class="badge" style="background:rgba(79,142,247,0.12);color:var(--accent);font-size:10px;padding:2px 8px;">Registered</span>
              @endif
            </td>
            <td><span class="utag">{{ $payerUnit }}</span></td>
            <td>{{ $due->due_date->format('M Y') }}</td>
            <td style="font-weight:600;">₹{{ number_format($due->amount, 2) }}</td>
            <td>
              <span class="badge {{ $due->status === 'PAID' ? 'bap' : ($due->status === 'OVERDUE' ? 'brj' : 'bpe') }}">
                {{ $due->status }}
              </span>
            </td>
            <td>
              @if($due->status === 'PAID')
                <div style="font-size:12px;font-weight:600;color:var(--green,#10b981);">
                  <i class="fas fa-check" style="margin-right:4px;"></i>{{ $due->paid_date?->format('d M Y') }}
                </div>
                @if($due->payment_method)
                  <div style="font-size:11px;color:var(--text-dim);">Method: {{ $due->payment_method }}</div>
                @endif
              @else
                <span style="color:var(--text-dim);font-size:11px;">Unpaid</span>
              @endif
            </td>
            <td>
              @if($due->status !== 'PAID')
                <button type="button" class="btn bp bsm" onclick="openRecordPaymentModal({{ $due->id }}, '{{ addslashes($payerName) }}', '{{ $due->due_date->format('M Y') }}', '{{ number_format($due->amount, 2) }}')" style="font-size:11px;padding:4px 8px;">
                  <i class="fas fa-check-circle"></i> Mark Paid
                </button>
              @else
                <span style="font-size:11px;color:var(--text-dim);"><i class="fas fa-lock" style="margin-right:4px;"></i>Settled</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="8" style="text-align:center;color:var(--text-dim);white-space:normal;padding:30px;">No dues generated yet for this scheme.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- ── TAB 2: ENROLLED MEMBERS SUMMARY ── --}}
  <div id="tabPanelMembers" class="tw" style="display:none;">
    <table style="min-width: 850px;">
      <thead>
        <tr>
          <th>#</th>
          <th>Member <span style="font-weight:400;font-size:10px;color:var(--text-dim);">(click name for dues)</span></th>
          <th>Type</th>
          <th>Unit</th>
          <th>Total Dues</th>
          <th>Paid</th>
          <th>Pending</th>
          <th>Amount (Paid / Total)</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($memberSummaries as $summary)
          @php
            $memberDetailUrl = route('admin.schemes.member-dues', [
                'id' => $scheme->id,
                'type' => $summary->member_type,
                'memberId' => $summary->member_id,
            ]);
          @endphp
          <tr>
            <td style="color:var(--text-dim);">{{ $loop->iteration }}</td>
            <td>
              <div class="mc2">
                <div class="av2" style="background:{{ $summary->is_third_party ? 'rgba(245,158,11,0.2)' : 'rgba(79,142,247,0.2)' }};display:flex;align-items:center;justify-content:center;color:{{ $summary->is_third_party ? '#F59E0B' : 'var(--accent-2)' }};font-weight:700;font-size:10px;">
                  {{ strtoupper(substr($summary->name, 0, 2)) }}
                </div>
                <div>
                  <a href="{{ $memberDetailUrl }}"
                     class="mn"
                     style="font-weight:600;text-decoration:none;color:{{ $summary->is_third_party ? '#F59E0B' : 'var(--accent)' }};display:inline-flex;align-items:center;gap:5px;"
                     onmouseover="this.style.textDecoration='underline'"
                     onmouseout="this.style.textDecoration='none'">
                    {{ $summary->name }}
                    <i class="fas fa-arrow-up-right-from-square" style="font-size:9px;opacity:0.7;"></i>
                  </a>
                  <div class="me">
                    @if($summary->membership_id)
                      <span style="font-family:monospace;color:var(--accent);margin-right:4px;">{{ $summary->membership_id }}</span>
                    @endif
                    {{ $summary->subtitle }}
                  </div>
                </div>
              </div>
            </td>
            <td>
              @if($summary->is_third_party)
                <span class="badge" style="background:rgba(245,158,11,0.15);color:#F59E0B;border:1px solid rgba(245,158,11,0.3);font-size:10px;padding:2px 8px;">Third-Party</span>
              @else
                <span class="badge" style="background:rgba(79,142,247,0.12);color:var(--accent);font-size:10px;padding:2px 8px;">Registered</span>
              @endif
            </td>
            <td><span class="utag">{{ $summary->unit_name }}</span></td>
            <td style="font-weight:600;">{{ $summary->total_dues }}</td>
            <td><span class="badge bap">{{ $summary->paid_count }} Paid</span></td>
            <td>
              @if($summary->pending_count > 0)
                <span class="badge {{ $summary->overdue_count > 0 ? 'brj' : 'bpe' }}">{{ $summary->pending_count }} Pending</span>
              @else
                <span style="font-size:11px;color:var(--green);">All Clear</span>
              @endif
            </td>
            <td style="font-size:12px;">
              <strong style="color:var(--green);">₹{{ number_format($summary->paid_amount, 2) }}</strong>
              <span style="color:var(--text-dim);">/ ₹{{ number_format($summary->total_amount, 2) }}</span>
            </td>
            <td>
              <a href="{{ $memberDetailUrl }}" class="btn bo bsm" style="font-size:11px;padding:4px 10px;">
                <i class="fas fa-eye"></i> View Dues
              </a>
            </td>
          </tr>
        @empty
          <tr><td colspan="9" style="text-align:center;color:var(--text-dim);padding:30px;">No enrolled members found for this scheme.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- ══ RECORD PAYMENT MODAL ══ --}}
<div class="mo" id="recordPaymentModal">
  <div class="md" style="width:420px;max-width:96vw;">
    <div class="mh">
      <div class="mt2"><i class="fas fa-receipt" style="margin-right:6px;color:var(--accent);"></i>Record Scheme Payment</div>
      <div class="mc3" onclick="cm('recordPaymentModal')"><i class="fas fa-times"></i></div>
    </div>
    <form action="{{ route('admin.schemes.payers.record-payment') }}" method="POST">
      @csrf
      <input type="hidden" name="due_id" id="pay_due_id">
      <div style="padding:14px 18px 0;">
        <div style="background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:8px;padding:12px;margin-bottom:14px;">
          <div style="font-size:11px;color:var(--text-dim);">Member:</div>
          <div id="pay_member_name" style="font-weight:700;font-size:14px;color:var(--text);margin-top:2px;">—</div>
          <div style="display:flex;justify-content:space-between;margin-top:8px;font-size:12px;">
            <div>Due Month: <b id="pay_month">—</b></div>
            <div>Amount: <b id="pay_amount" style="color:var(--accent);">₹0.00</b></div>
          </div>
        </div>
      </div>
      <div class="fgrid" style="padding:0 18px;">
        <div class="fg s2">
          <label>Payment Method <span style="color:var(--red)">*</span></label>
          <select name="payment_method" required>
            <option value="Cash">Cash</option>
            <option value="UPI">UPI / GPay / PhonePe</option>
            <option value="Bank Transfer">Bank Transfer / NEFT</option>
            <option value="Cheque">Cheque</option>
            <option value="Other">Other</option>
          </select>
        </div>
        <div class="fg s2">
          <label>Paid Date <span style="color:var(--red)">*</span></label>
          <input type="date" name="paid_date" value="{{ date('Y-m-d') }}" required>
        </div>
        <div class="fg s2">
          <label>Notes / Reference (optional)</label>
          <input type="text" name="notes" placeholder="e.g. Receipt #1234 or UPI Ref">
        </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('recordPaymentModal')">Cancel</button>
        <button type="submit" class="btn bp"><i class="fas fa-check"></i> Confirm Payment</button>
      </div>
    </form>
  </div>
</div>

@endsection

@section('scripts')
<script>
function openRecordPaymentModal(dueId, memberName, month, amount) {
  document.getElementById('pay_due_id').value = dueId;
  document.getElementById('pay_member_name').textContent = memberName;
  document.getElementById('pay_month').textContent = month;
  document.getElementById('pay_amount').textContent = '₹' + amount;
  om('recordPaymentModal');
}

function switchSchemeTab(tab) {
  const isDues = tab === 'dues';
  document.getElementById('tabPanelDues').style.display = isDues ? '' : 'none';
  document.getElementById('tabPanelMembers').style.display = isDues ? 'none' : '';
  document.getElementById('duesFilterControls').style.display = isDues ? 'flex' : 'none';

  document.getElementById('tabBtnDues').className = isDues ? 'btn bp bsm' : 'btn bo bsm';
  document.getElementById('tabBtnMembers').className = isDues ? 'btn bo bsm' : 'btn bp bsm';
}

function applyDuesFilter() {
  const q = (document.getElementById('filterSearch')?.value || '').trim().toLowerCase();
  const type = document.getElementById('filterType')?.value || '';
  const status = document.getElementById('filterStatus')?.value || '';

  document.querySelectorAll('#duesTableBody .due-row').forEach(row => {
    const matchName = !q || (row.dataset.name || '').includes(q);
    const matchType = !type || row.dataset.type === type;
    const matchStatus = !status || row.dataset.status === status;
    row.style.display = (matchName && matchType && matchStatus) ? '' : 'none';
  });
}
</script>
@endsection
