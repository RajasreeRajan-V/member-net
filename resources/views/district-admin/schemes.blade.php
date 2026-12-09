@extends('layouts.district-admin')
@section('title', 'Schemes')
@section('page_title', 'Schemes')

@section('content')

<div class="card">
  <div class="ch">
    <div class="ct"><i class="fas fa-piggy-bank"></i> Schemes</div>
    <button class="btn bp bsm" onclick="om('createSchemeModal')">
      <i class="fas fa-plus"></i> New Scheme
    </button>
  </div>

  <div class="tw">
    <table>
      <thead>
        <tr>
          <th>Title</th>
          <th>Amount / Month</th>
          <th>Duration</th>
          <th>Start – End</th>
          <th>Assigned Members</th>
          <th>Dues Generated</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($schemes as $scheme)
          <tr>
            <td style="white-space:normal;font-weight:600;">{{ $scheme->title }}</td>
            <td>₹{{ number_format($scheme->amount, 2) }}</td>
            <td>{{ $scheme->duration_months }} months</td>
            <td>
              {{ $scheme->start_date->format('d M Y') }}
              @if($scheme->end_date) – {{ $scheme->end_date->format('d M Y') }} @endif
            </td>
            <td>
              <button type="button" class="ca" style="background:none;border:none;cursor:pointer;padding:0;text-decoration:underline;"
                      onclick="viewSchemeMembers({{ $scheme->id }})">
                {{ $scheme->members_count }} member(s) — View
              </button>
            </td>
            <td>
              <a href="{{ route('district-admin.schemes.payers', $scheme->id) }}" class="ca">
                {{ $scheme->dues_count }} dues
              </a>
            </td>
            <td>
              <span class="badge {{ $scheme->is_active ? 'bap' : 'brj' }}">
                {{ $scheme->is_active ? 'ACTIVE' : 'INACTIVE' }}
              </span>
            </td>
            <td>
              <div class="abr">
                <button class="ab ed" title="Edit"
                  onclick="editScheme({{ $scheme->id }})">
                  <i class="fas fa-pen"></i>
                </button>

                <form action="{{ route('district-admin.schemes.toggle') }}" method="POST" style="display:inline;">
                  @csrf
                  @method('PUT')
                  <input type="hidden" name="id" value="{{ $scheme->id }}">
                  <button type="submit" class="ab" title="{{ $scheme->is_active ? 'Deactivate' : 'Activate' }}">
                    <i class="fas fa-power-off"></i>
                  </button>
                </form>

                <form action="{{ route('district-admin.schemes.delete') }}" method="POST" style="display:inline;"
                  onsubmit="return confirm('Delete this scheme?')">
                  @csrf
                  @method('DELETE')
                  <input type="hidden" name="id" value="{{ $scheme->id }}">
                  <button type="submit" class="ab rej" title="Delete">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="8" style="text-align:center;color:var(--text-dim);white-space:normal;">No schemes created yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div style="padding:0 18px 18px;">
    {{ $schemes->links() }}
  </div>
</div>

{{-- ══ CREATE MODAL ══ --}}
<div class="mo" id="createSchemeModal">
  <div class="md">
    <div class="mh">
      <div class="mt2">New Scheme</div>
      <div class="mc3" onclick="cm('createSchemeModal')"><i class="fas fa-times"></i></div>
    </div>
    <form action="{{ route('district-admin.schemes.store') }}" method="POST">
      @csrf
      <input type="hidden" name="form_type" value="create_scheme">

      @if ($errors->any() && old('form_type') === 'create_scheme')
        <div style="margin:0 18px 12px;padding:10px 12px;border-radius:8px;background:rgba(220,53,69,0.08);border:1px solid var(--red);color:var(--red);font-size:12px;">
          <strong>Please fix the following:</strong>
          <ul style="margin:6px 0 0 18px;padding:0;">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="fgrid">
        <div class="fg s2">
          <label>Title</label>
          <input type="text" name="title" maxlength="200" value="{{ old('form_type') === 'create_scheme' ? old('title') : '' }}" required>
        </div>
        <div class="fg s2">
          <label>Description</label>
          <textarea name="description" rows="3">{{ old('form_type') === 'create_scheme' ? old('description') : '' }}</textarea>
        </div>
        <div class="fg">
          <label>Amount per Month (₹, max 7 digits)</label>
          <input type="number" step="0.01" min="0.01" max="9999999" name="amount" value="{{ old('form_type') === 'create_scheme' ? old('amount') : '' }}" required>
        </div>
        <div class="fg">
          <label>Duration (Months, max 360)</label>
          <input type="number" min="1" max="360" name="duration_months" id="create_duration_months" value="{{ old('form_type') === 'create_scheme' ? old('duration_months') : '' }}" required>
        </div>
        <div class="fg">
          <label>Start Date</label>
          <input type="date" name="start_date" id="create_start_date"
                 min="{{ \Carbon\Carbon::today()->subMonthsNoOverflow(6)->toDateString() }}"
                 value="{{ old('form_type') === 'create_scheme' ? old('start_date') : '' }}"
                 required>
          @error('start_date') <span style="color:var(--red);font-size:11px;">{{ $message }}</span> @enderror
        </div>
        <div class="fg">
          <label>End Date (optional)</label>
          <input type="date" name="end_date" id="create_end_date"
                 min="{{ \Carbon\Carbon::today()->subMonthsNoOverflow(6)->toDateString() }}"
                 value="{{ old('form_type') === 'create_scheme' ? old('end_date') : '' }}">
          <span id="create_end_date_error" style="color:var(--red);font-size:11px;display:none;"></span>
          @error('end_date') <span style="color:var(--red);font-size:11px;">{{ $message }}</span> @enderror
        </div>

        <div class="fg s2">
          <label>
            Select Members
            <span style="font-weight:400;text-transform:none;letter-spacing:0;color:var(--text-dim);">
              (only chosen members will see and pay this scheme)
            </span>
          </label>

          <input type="text" placeholder="🔍 Search members..."
                 onkeyup="filterMemberList('create_member_list', this.value)"
                 style="margin-bottom:8px;">

          <div style="display:flex;gap:8px;margin-bottom:8px;align-items:center;">
            <button type="button" class="btn bo bsm" onclick="toggleAllCheckboxes('create_member_list', true, 'create_selected_count')">Select All</button>
            <button type="button" class="btn bo bsm" onclick="toggleAllCheckboxes('create_member_list', false, 'create_selected_count')">Clear All</button>
            <span id="create_selected_count" style="font-size:11px;color:var(--text-dim);margin-left:auto;">0 selected</span>
          </div>

          <div id="create_member_list"
               style="max-height:220px;overflow-y:auto;border:1px solid var(--border);border-radius:8px;padding:8px;">
            @foreach ($allMembers as $m)
              <label class="member-check-row"
                     style="display:flex;align-items:center;gap:10px;padding:7px 8px;border-radius:6px;cursor:pointer;"
                     onmouseover="this.style.background='rgba(79,142,247,0.08)'"
                     onmouseout="this.style.background='transparent'">
                <input type="checkbox" name="member_ids[]" value="{{ $m->id }}"
                       {{ (old('form_type') === 'create_scheme' && in_array($m->id, old('member_ids', []))) ? 'checked' : '' }}
                       onchange="updateSelectedCount('create_member_list', 'create_selected_count')"
                       style="width:16px;height:16px;flex-shrink:0;">
                <span style="font-size:13px;">
                  {{ $m->user->name ?? '—' }}
                  <span style="color:var(--text-dim);font-size:11px;">({{ $m->user->email ?? '' }})</span>
                  <span style="color:var(--text-dim);font-size:11px;">· {{ $m->unit->name ?? '—' }}</span>
                </span>
              </label>
            @endforeach
          </div>
        </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('createSchemeModal')">Cancel</button>
        <button type="submit" class="btn bp">Create Scheme</button>
      </div>
    </form>
  </div>
</div>

{{-- ══ EDIT MODAL ══ --}}
<div class="mo" id="editSchemeModal">
  <div class="md">
    <div class="mh">
      <div class="mt2">Edit Scheme</div>
      <div class="mc3" onclick="cm('editSchemeModal')"><i class="fas fa-times"></i></div>
    </div>
    <form action="{{ route('district-admin.schemes.update') }}" method="POST">
      @csrf
      @method('PUT')
      <input type="hidden" name="form_type" value="edit_scheme">
      <input type="hidden" name="id" id="edit_scheme_id" value="{{ old('form_type') === 'edit_scheme' ? old('id') : '' }}">

      @if ($errors->any() && old('form_type') === 'edit_scheme')
        <div style="margin:0 18px 12px;padding:10px 12px;border-radius:8px;background:rgba(220,53,69,0.08);border:1px solid var(--red);color:var(--red);font-size:12px;">
          <strong>Please fix the following:</strong>
          <ul style="margin:6px 0 0 18px;padding:0;">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="fgrid">
        <div class="fg s2">
          <label>Title</label>
          <input type="text" name="title" id="edit_title" maxlength="200"
                 value="{{ old('form_type') === 'edit_scheme' ? old('title') : '' }}" required>
        </div>
        <div class="fg s2">
          <label>Description</label>
          <textarea name="description" id="edit_description" rows="3">{{ old('form_type') === 'edit_scheme' ? old('description') : '' }}</textarea>
        </div>
        <div class="fg">
          <label>Amount per Month (₹, max 7 digits)</label>
          <input type="number" step="0.01" min="0.01" max="9999999" name="amount" id="edit_amount"
                 value="{{ old('form_type') === 'edit_scheme' ? old('amount') : '' }}" required>
        </div>
        <div class="fg">
          <label>Duration (Months, max 360)</label>
          <input type="number" min="1" max="360" name="duration_months" id="edit_duration_months"
                 value="{{ old('form_type') === 'edit_scheme' ? old('duration_months') : '' }}" required>
        </div>
        <div class="fg">
          <label>Start Date</label>
          <input type="date" name="start_date" id="edit_start_date"
                 value="{{ old('form_type') === 'edit_scheme' ? old('start_date') : '' }}"
                 onchange="document.getElementById('edit_end_date').min = this.value;"
                 required>
        </div>
        <div class="fg">
          <label>End Date</label>
          <input type="date" name="end_date" id="edit_end_date"
                 value="{{ old('form_type') === 'edit_scheme' ? old('end_date') : '' }}">
        </div>
        <div class="fg s2" id="edit_date_locked_note" style="display:none;margin-top:-6px;">
          <span style="color:var(--text-dim);font-size:11px;"><i class="fas fa-lock" style="margin-right:4px;"></i>Scheme dates cannot be edited once the scheme has overdue dues.</span>
        </div>

        <div class="fg s2">
          <label>
            Select Members
            <span style="font-weight:400;text-transform:none;letter-spacing:0;color:var(--text-dim);">
              (only chosen members will see and pay this scheme)
            </span>
          </label>

          <input type="text" placeholder="🔍 Search members..."
                 onkeyup="filterMemberList('edit_member_list', this.value)"
                 style="margin-bottom:8px;">

          <div style="display:flex;gap:8px;margin-bottom:8px;align-items:center;">
            <button type="button" class="btn bo bsm" onclick="toggleAllCheckboxes('edit_member_list', true, 'edit_selected_count')">Select All</button>
            <button type="button" class="btn bo bsm" onclick="toggleAllCheckboxes('edit_member_list', false, 'edit_selected_count')">Clear All</button>
            <span id="edit_selected_count" style="font-size:11px;color:var(--text-dim);margin-left:auto;">0 selected</span>
          </div>

          <div id="edit_member_list"
               style="max-height:220px;overflow-y:auto;border:1px solid var(--border);border-radius:8px;padding:8px;">
            @foreach ($allMembers as $m)
              <label class="member-check-row"
                     style="display:flex;align-items:center;gap:10px;padding:7px 8px;border-radius:6px;cursor:pointer;"
                     onmouseover="this.style.background='rgba(79,142,247,0.08)'"
                     onmouseout="this.style.background='transparent'">
                <input type="checkbox" name="member_ids[]" value="{{ $m->id }}"
                       {{ (old('form_type') === 'edit_scheme' && in_array($m->id, old('member_ids', []))) ? 'checked' : '' }}
                       onchange="updateSelectedCount('edit_member_list', 'edit_selected_count')"
                       style="width:16px;height:16px;flex-shrink:0;">
                <span style="font-size:13px;">
                  {{ $m->user->name ?? '—' }}
                  <span style="color:var(--text-dim);font-size:11px;">({{ $m->user->email ?? '' }})</span>
                  <span style="color:var(--text-dim);font-size:11px;">· {{ $m->unit->name ?? '—' }}</span>
                </span>
              </label>
            @endforeach
          </div>
        </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo" onclick="cm('editSchemeModal')">Cancel</button>
        <button type="submit" class="btn bp">Save Changes</button>
      </div>
    </form>
  </div>
</div>

{{-- ══ VIEW MEMBERS MODAL ══ --}}
<div class="mo" id="viewMembersModal">
  <div class="md" style="width:420px">
    <div class="mh">
      <div class="mt2" id="viewMembersTitle">Assigned Members</div>
      <div class="mc3" onclick="cm('viewMembersModal')"><i class="fas fa-times"></i></div>
    </div>
    <div id="viewMembersList" style="max-height:400px;overflow-y:auto;padding:0 18px 18px;"></div>
  </div>
</div>

@endsection

@section('scripts')
<script>
function toggleAllCheckboxes(containerId, checked, countId) {
  document.querySelectorAll(`#${containerId} .member-check-row`).forEach(row => {
    if (row.style.display !== 'none') {
      row.querySelector('input[type="checkbox"]').checked = checked;
    }
  });
  updateSelectedCount(containerId, countId);
}

function updateSelectedCount(containerId, countId) {
  const checked = document.querySelectorAll(`#${containerId} input[type="checkbox"]:checked`).length;
  document.getElementById(countId).textContent = checked + ' selected';
}

function filterMemberList(containerId, query) {
  query = query.toLowerCase();
  document.querySelectorAll(`#${containerId} .member-check-row`).forEach(row => {
    const text = row.textContent.toLowerCase();
    row.style.display = text.includes(query) ? 'flex' : 'none';
  });
}

function editScheme(id) {
  fetch(`{{ url('/district-admin/schemes') }}/${id}/detail`)
    .then(res => res.json())
    .then(data => {
      document.getElementById('edit_scheme_id').value = id;
      document.getElementById('edit_title').value = data.title;
      document.getElementById('edit_description').value = data.description ?? '';
      document.getElementById('edit_amount').value = data.amount;
      document.getElementById('edit_duration_months').value = data.duration_months;
      const editStartEl = document.getElementById('edit_start_date');
      const editEndEl = document.getElementById('edit_end_date');
      const lockNoteEl = document.getElementById('edit_date_locked_note');
      const locked = Boolean(data.date_locked);
      editStartEl.value = data.start_date_raw;
      editEndEl.min = data.start_date_raw;
      editEndEl.value = data.end_date_raw ?? '';
      editStartEl.readOnly = locked;
      editEndEl.readOnly = locked;
      editStartEl.style.pointerEvents = locked ? 'none' : '';
      editEndEl.style.pointerEvents = locked ? 'none' : '';
      editStartEl.style.opacity = locked ? '0.65' : '';
      editEndEl.style.opacity = locked ? '0.65' : '';
      if (lockNoteEl) lockNoteEl.style.display = locked ? 'block' : 'none';

      const assignedIds = (data.member_ids || []).map(String);
      document.querySelectorAll('#edit_member_list input[type="checkbox"]').forEach(cb => {
        cb.checked = assignedIds.includes(cb.value);
      });
      updateSelectedCount('edit_member_list', 'edit_selected_count');

      om('editSchemeModal');
    })
    .catch(() => alert('Failed to load scheme data!'));
}

function viewSchemeMembers(id) {
  fetch(`{{ url('/district-admin/schemes') }}/${id}/detail`)
    .then(res => res.json())
    .then(data => {
      const list = document.getElementById('viewMembersList');
      list.innerHTML = '';

      if (!data.members || data.members.length === 0) {
        list.innerHTML = '<div style="padding:12px 0;color:var(--text-dim);text-align:center;">No members assigned.</div>';
      } else {
        data.members.forEach(m => {
          list.innerHTML += `
            <div style="padding:10px 0;border-bottom:1px solid var(--border);">
              <div style="font-weight:600;font-size:13px;">${m.name}</div>
              <div style="font-size:11px;color:var(--text-dim);">${m.email}${m.unit ? ' · ' + m.unit : ''}</div>
            </div>`;
        });
      }

      document.getElementById('viewMembersTitle').textContent = data.title + ' — Assigned Members';
      om('viewMembersModal');
    })
    .catch(() => alert('Failed to load member list!'));
}

function addMonthsNoOverflow(dateStr, months) {
  if (!dateStr || !months || months < 1) return '';
  const [y, m, d] = dateStr.split('-').map(Number);
  const targetMonthIndex = (m - 1) + months;
  const targetYear = y + Math.floor(targetMonthIndex / 12);
  const targetMonth = ((targetMonthIndex % 12) + 12) % 12;
  const daysInTargetMonth = new Date(targetYear, targetMonth + 1, 0).getDate();
  const clampedDay = Math.min(d, daysInTargetMonth);
  return `${targetYear}-${String(targetMonth + 1).padStart(2, '0')}-${String(clampedDay).padStart(2, '0')}`;
}

function initCreateSchemeEndDateSync() {
  const durationEl = document.getElementById('create_duration_months');
  const startEl = document.getElementById('create_start_date');
  const endEl = document.getElementById('create_end_date');
  const errEl = document.getElementById('create_end_date_error');
  if (!durationEl || !startEl || !endEl) return;

  const showErr = (msg) => {
    if (!errEl) return;
    if (msg) {
      errEl.textContent = msg;
      errEl.style.display = 'block';
    } else {
      errEl.textContent = '';
      errEl.style.display = 'none';
    }
  };

  const syncEndDate = () => {
    const startVal = startEl.value;
    const months = parseInt(durationEl.value, 10);
    endEl.min = startVal || '{{ \Carbon\Carbon::today()->subMonthsNoOverflow(6)->toDateString() }}';

    if (startVal && Number.isInteger(months) && months >= 1) {
      const maxEnd = addMonthsNoOverflow(startVal, months);
      endEl.max = maxEnd;
      endEl.value = maxEnd;
      showErr('');
    } else {
      endEl.removeAttribute('max');
      showErr('');
    }
  };

  const validateEndDate = () => {
    const startVal = startEl.value;
    const months = parseInt(durationEl.value, 10);
    const endVal = endEl.value;
    if (!endVal) {
      showErr('');
      return;
    }
    if (startVal && endVal < startVal) {
      showErr('End date cannot be earlier than start date.');
      endEl.value = startVal;
      return;
    }
    if (startVal && Number.isInteger(months) && months >= 1) {
      const maxEnd = addMonthsNoOverflow(startVal, months);
      if (endVal > maxEnd) {
        showErr(`End date cannot exceed ${months} month(s) from start date (max ${maxEnd}).`);
        endEl.value = maxEnd;
        return;
      }
    }
    showErr('');
  };

  durationEl.addEventListener('input', syncEndDate);
  durationEl.addEventListener('change', syncEndDate);
  startEl.addEventListener('change', syncEndDate);
  endEl.addEventListener('input', validateEndDate);
  endEl.addEventListener('change', validateEndDate);

  if (startEl.value && Number.isInteger(parseInt(durationEl.value, 10)) && parseInt(durationEl.value, 10) >= 1) {
    endEl.min = startEl.value;
    endEl.max = addMonthsNoOverflow(startEl.value, parseInt(durationEl.value, 10));
  }
}

function initEditSchemeEndDateSync() {
  const durationEl = document.getElementById('edit_duration_months');
  const startEl = document.getElementById('edit_start_date');
  const endEl = document.getElementById('edit_end_date');
  if (!durationEl || !startEl || !endEl) return;

  const syncEditEndDate = () => {
    const startVal = startEl.value;
    const months = parseInt(durationEl.value, 10);
    if (startVal) {
      endEl.min = startVal;
    }
    if (startVal && Number.isInteger(months) && months >= 1) {
      const maxEnd = addMonthsNoOverflow(startVal, months);
      endEl.max = maxEnd;
      endEl.value = maxEnd;
    }
  };

  durationEl.addEventListener('input', syncEditEndDate);
  durationEl.addEventListener('change', syncEditEndDate);
  startEl.addEventListener('change', () => {
    if (!startEl.readOnly) {
      syncEditEndDate();
    }
  });
}

document.addEventListener('DOMContentLoaded', function () {
  initCreateSchemeEndDateSync();
  initEditSchemeEndDateSync();
  @if ($errors->any())
    @if (old('form_type') === 'create_scheme')
      om('createSchemeModal');
      document.getElementById('create_end_date').min = document.getElementById('create_start_date').value || '';
    @elseif (old('form_type') === 'edit_scheme')
      om('editSchemeModal');
      document.getElementById('edit_end_date').min = document.getElementById('edit_start_date').value || '';
    @endif
  @endif
});
</script>
@endsection