@extends('unit-admin.layout')
@section('title', $memberInfo->name . ' — Scheme Dues')
@section('page_title', $memberInfo->name . ' — Scheme Dues')

@section('content')

@php
  $totalDuesCount   = $dues->count();
  $paidDuesCount    = $dues->where('status', 'PAID')->count();
  $pendingDuesCount = $dues->whereIn('status', ['DUE', 'OVERDUE'])->count();
  $totalAmount      = $dues->sum('amount');
  $paidAmount       = $dues->where('status', 'PAID')->sum('amount');
  $pendingAmount    = $dues->whereIn('status', ['DUE', 'OVERDUE'])->sum('amount');
  $progressPct      = $totalDuesCount > 0 ? round(($paidDuesCount / $totalDuesCount) * 100) : 0;
@endphp

  {{-- ── MEMBER & SCHEME SUMMARY BANNER ── --}}
  <div class="card" style="margin-bottom:18px;">
    <div class="ch" style="flex-wrap:wrap;gap:10px;">
      <div class="ct">
        <i class="fas fa-user-check"></i> Member Scheme Dues Detail
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('unit-admin.schemes.payers', $scheme->id) }}" class="btn bo bsm">
          <i class="fas fa-arrow-left"></i> Back to Scheme Dues
        </a>
        <a href="{{ route('unit-admin.schemes') }}" class="btn bo bsm">
          <i class="fas fa-piggy-bank"></i> All Schemes
        </a>
      </div>
    </div>

    <div style="padding:18px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
      <div style="display:flex;align-items:center;gap:14px;">
        @if($memberInfo->photo)
          <img src="{{ $memberInfo->photo }}" alt="{{ $memberInfo->name }}"
               style="width:54px;height:54px;border-radius:10px;object-fit:cover;border:1px solid var(--border);flex-shrink:0;">
        @else
          <div style="width:54px;height:54px;border-radius:10px;background:{{ $memberInfo->is_third_party ? 'rgba(245,158,11,0.15)' : 'rgba(79,142,247,0.15)' }};color:{{ $memberInfo->is_third_party ? '#F59E0B' : 'var(--accent)' }};display:flex;align-items:center;justify-content:center;font-weight:700;font-size:18px;flex-shrink:0;">
            {{ strtoupper(substr($memberInfo->name, 0, 2)) }}
          </div>
        @endif

        <div>
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span style="font-size:17px;font-weight:700;color:var(--text);">{{ $memberInfo->name }}</span>
            @if($memberInfo->is_third_party)
              <span class="badge" style="background:rgba(245,158,11,0.15);color:#F59E0B;border:1px solid rgba(245,158,11,0.3);font-size:10px;padding:2px 8px;">Third-Party</span>
            @else
              <span class="badge" style="background:rgba(79,142,247,0.12);color:var(--accent);font-size:10px;padding:2px 8px;">Registered</span>
            @endif
            @if($memberInfo->membership_id)
              <span style="font-family:monospace;font-size:11px;font-weight:700;background:rgba(79,142,247,0.12);color:var(--accent);padding:2px 7px;border-radius:5px;">
                {{ $memberInfo->membership_id }}
              </span>
            @endif
          </div>

          <div style="display:flex;gap:14px;flex-wrap:wrap;margin-top:6px;font-size:12px;color:var(--text-dim);">
            <span><i class="fas fa-building" style="margin-right:4px;opacity:0.7;"></i>{{ $memberInfo->unit_name }}</span>
            @if($memberInfo->phone)
              <span><i class="fas fa-phone" style="margin-right:4px;opacity:0.7;"></i>{{ $memberInfo->phone }}</span>
            @endif
            @if($memberInfo->email)
              <span><i class="fas fa-envelope" style="margin-right:4px;opacity:0.7;"></i>{{ $memberInfo->email }}</span>
            @endif
            @if($memberInfo->organization)
              <span><i class="fas fa-store" style="margin-right:4px;opacity:0.7;"></i>{{ $memberInfo->organization }}</span>
            @endif
          </div>
        </div>
      </div>

      <div style="text-align:right;background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:10px;padding:10px 14px;">
        <div style="font-size:10px;color:var(--text-dim);text-transform:uppercase;letter-spacing:0.5px;">Scheme</div>
        <div style="font-size:14px;font-weight:700;color:var(--text);margin-top:2px;">{{ $scheme->title }}</div>
        <div style="font-size:12px;color:var(--accent);margin-top:2px;">
          ₹{{ number_format($scheme->amount, 2) }}/month &bull; {{ $scheme->duration_months }} months
        </div>
      </div>
    </div>
  </div>

  {{-- ── KPI CARDS ── --}}
  <div class="sg">
    <div class="sc" style="--ca:#22d3ee;">
      <div class="st">
        <div class="si" style="background:rgba(34,211,238,0.15)">
          <i class="fas fa-receipt" style="color:#22d3ee"></i>
        </div>
        <span class="str tn">● {{ $totalDuesCount }} Months</span>
      </div>
      <div class="sv">₹{{ number_format($totalAmount, 2) }}</div>
      <div class="sl2">Total Generated Dues</div>
    </div>

    <div class="sc" style="--ca:var(--green);">
      <div class="st">
        <div class="si" style="background:rgba(52,211,153,0.15)">
          <i class="fas fa-check-circle" style="color:var(--green)"></i>
        </div>
        <span class="str" style="background:rgba(52,211,153,0.15);color:var(--green);">● {{ $paidDuesCount }} Paid</span>
      </div>
      <div class="sv">₹{{ number_format($paidAmount, 2) }}</div>
      <div class="sl2">Paid Amount</div>
    </div>

    <div class="sc" style="--ca:var(--orange);">
      <div class="st">
        <div class="si" style="background:rgba(251,146,60,0.15)">
          <i class="fas fa-clock" style="color:var(--orange)"></i>
        </div>
        <span class="str" style="background:rgba(251,146,60,0.15);color:var(--orange);">● {{ $pendingDuesCount }} Pending</span>
      </div>
      <div class="sv">₹{{ number_format($pendingAmount, 2) }}</div>
      <div class="sl2">Pending / Overdue</div>
    </div>

    <div class="sc" style="--ca:var(--accent);">
      <div class="st">
        <div class="si" style="background:rgba(79,142,247,0.15)">
          <i class="fas fa-chart-pie" style="color:var(--accent)"></i>
        </div>
        <span class="str tu">● Progress</span>
      </div>
      <div class="sv">{{ $progressPct }}%</div>
      <div class="sl2">{{ $paidDuesCount }} of {{ $totalDuesCount }} Installments Paid</div>
    </div>
  </div>

  {{-- ── GENERATED DUES TABLE FOR THIS MEMBER ── --}}
  <div class="card">
    <div class="ch">
      <div class="ct"><i class="fas fa-calendar-alt"></i> All Generated Dues for {{ $memberInfo->name }}</div>
    </div>

    @if(session('success'))
      <div style="margin:12px 18px 0;padding:10px 14px;border-radius:8px;background:rgba(52,211,153,0.1);border:1px solid var(--green,#10b981);color:var(--green,#10b981);font-size:12px;">
        <i class="fas fa-check-circle" style="margin-right:6px;"></i>{{ session('success') }}
      </div>
    @endif

    <div class="tw">
      <table style="min-width: 820px;">
        <thead>
          <tr>
            <th>#</th>
            <th>Installment Month</th>
            <th>Due Date</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Paid Date</th>
            <th>Payment Method</th>
            <th>Notes / Reference</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($dues as $due)
            <tr>
              <td style="color:var(--text-dim);">{{ $loop->iteration }}</td>
              <td style="font-weight:600;">{{ $due->due_date->format('M Y') }}</td>
              <td style="color:var(--text-dim);">{{ $due->due_date->format('d M Y') }}</td>
              <td style="font-weight:600;">₹{{ number_format($due->amount, 2) }}</td>
              <td>
                <span class="badge {{ $due->status === 'PAID' ? 'bap' : ($due->status === 'OVERDUE' ? 'brj' : 'bpe') }}">
                  {{ $due->status }}
                </span>
              </td>
              <td>
                @if($due->status === 'PAID' && $due->paid_date)
                  <span style="color:var(--green,#10b981);font-weight:600;">
                    <i class="fas fa-check" style="margin-right:4px;"></i>{{ $due->paid_date->format('d M Y') }}
                  </span>
                @else
                  <span style="color:var(--text-dim);">—</span>
                @endif
              </td>
              <td style="color:var(--text-dim);">{{ $due->payment_method ?: ($due->status === 'PAID' ? 'Online' : '—') }}</td>
              <td style="color:var(--text-dim);font-size:12px;">{{ $due->notes ?: '—' }}</td>
              <td>
                @if($due->status === 'PAID')
                  <span style="font-size:11px;color:var(--text-dim);"><i class="fas fa-lock" style="margin-right:4px;"></i>Settled</span>
                @elseif($memberInfo->is_third_party)
                  <button type="button" class="btn bp bsm"
                          onclick="openRecordPaymentModal({{ $due->id }}, '{{ addslashes($memberInfo->name) }}', '{{ $due->due_date->format('M Y') }}', '{{ number_format($due->amount, 2) }}')"
                          style="font-size:11px;padding:4px 8px;">
                    <i class="fas fa-check-circle"></i> Mark Paid
                  </button>
                @else
                  <span style="font-size:11px;color:var(--text-dim);" title="Registered members pay via the mobile app"><i class="fas fa-mobile-alt" style="margin-right:4px;"></i>App Payment</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="9" style="text-align:center;color:var(--text-dim);padding:36px;">
                No dues generated for this member under this scheme.
              </td>
            </tr>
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
      <form action="{{ route('unit-admin.schemes.payers.record-payment') }}" method="POST">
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
</script>
@endsection
