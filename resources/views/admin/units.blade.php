@extends('layouts.admin')
@section('title', 'Units')
@section('page_title', 'Units')

@section('content')

<div class="card">
  <div class="ch">
    <div class="ct"><i class="fas fa-building"></i>All Units</div>
    <button class="btn bp bsm" onclick="resetAddUnitModal(); om('addUnitM')">
      <i class="fas fa-plus"></i>Add Unit
    </button>
  </div>
  <div class="tw">
    <table style="min-width: 760px;">
      <thead>
        <tr>
          <th>#</th>
          <th>Unit ID</th>
          <th>Unit Name</th>
          <th>Certificate Logo</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($units as $unit)
        <tr>
          <td style="color:var(--text-dim)">{{ $loop->iteration }}</td>
          <td>
            <span style="font-family:monospace;font-weight:700;color:var(--accent);background:rgba(79,142,247,0.1);padding:3px 8px;border-radius:6px;border:1px solid rgba(79,142,247,0.25);letter-spacing:1px;">
              {{ $unit->unit_id ?? str_pad($unit->id, 6, '0', STR_PAD_LEFT) }}
            </span>
          </td>
          <td><b>{{ $unit->name }}</b></td>
          <td>
            @if($unit->certificate_logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($unit->certificate_logo))
              <div style="display:flex;align-items:center;gap:8px;">
                <div style="width:34px;height:34px;border-radius:6px;background:#fff;border:1px solid var(--border);display:flex;align-items:center;justify-content:center;padding:2px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.08);">
                  <img src="{{ asset('storage/' . $unit->certificate_logo) }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                </div>
                <span class="badge bac" style="font-size:9.5px;padding:2px 6px;">Custom Logo</span>
              </div>
            @else
              <span class="badge" style="background:rgba(255,255,255,0.06);color:var(--text-dim);font-size:9.5px;padding:2px 7px;">Default Central</span>
            @endif
          </td>
          <td>
            <div class="abr">
              {{-- CERTIFICATE SETTINGS --}}
              <div class="ab vw"
                onclick='openCertConfigModal(@json($unit))'
                title="Configure Certificate">
                <i class="fas fa-certificate"></i>
              </div>

              <div class="ab ed"
                onclick="editUnit(
                  {{ $unit->id }},
                  '{{ addslashes($unit->name) }}')">
                <i class="fas fa-edit"></i>
              </div>
              <form method="POST"
                action="{{ route('admin.units.delete') }}"
                onsubmit="return confirm('Delete {{ addslashes($unit->name) }}?')"
                style="display:inline">
                @csrf @method('DELETE')
                <input type="hidden" name="id" value="{{ $unit->id }}">
                <button type="submit" class="ab rej">
                  <i class="fas fa-trash"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="5"
            style="text-align:center;color:var(--text-dim);padding:30px;">
            No units yet
          </td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div style="margin-top:16px;">
    {{ $units->appends(request()->query())->links('pagination.custom') }}
  </div>
</div>

<div id="addUnitM" class="mo">
  <div class="md">
    <div class="mh">
      <span class="mt2">Add Unit</span>
      <div class="mc3" onclick="resetAddUnitModal(); cm('addUnitM')">
        <i class="fas fa-times"></i>
      </div>
    </div>
    <form method="POST" action="{{ route('admin.units.store') }}" id="addUnitForm">
      @csrf
      <input type="hidden" name="form" value="create">

      @if ($errors->any() && old('form') === 'create')
        <div id="addUnitError" style="margin:14px 18px 0;padding:10px 12px;
                    background:rgba(239,68,68,0.1);
                    border:1px solid rgba(239,68,68,0.3);
                    border-radius:8px;font-size:12px;color:#f87171;">
          <ul style="margin:0;padding-left:16px;">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="fgrid c1">
        <div class="fg">
          <label>Unit Name</label>
          <input type="text" name="name" id="addUnitName"
                 maxlength="100"
                 pattern="[A-Za-z\s'\-]+"
                 title="Letters, spaces, hyphens and apostrophes only"
                 value="{{ old('form') === 'create' ? old('name') : '' }}"
                 placeholder="Enter Unit name" required>
        </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo"
                onclick="resetAddUnitModal(); cm('addUnitM')">Cancel</button>
        <button type="submit" class="btn bp">
          <i class="fas fa-plus"></i>Add Unit
        </button>
      </div>
    </form>
  </div>
</div>

<div id="editUnitM" class="mo">
  <div class="md">
    <div class="mh">
      <span class="mt2">Edit Unit</span>
      <div class="mc3" onclick="resetEditUnitModal(); cm('editUnitM')">
        <i class="fas fa-times"></i>
      </div>
    </div>
    <form method="POST" action="{{ route('admin.units.update') }}" id="editUnitForm">
      @csrf @method('PUT')
      <input type="hidden" name="form" value="edit">
      <input type="hidden" name="id" id="editUnitId">

      @if ($errors->any() && old('form') === 'edit')
        <div id="editUnitError" style="margin:14px 18px 0;padding:10px 12px;
                    background:rgba(239,68,68,0.1);
                    border:1px solid rgba(239,68,68,0.3);
                    border-radius:8px;font-size:12px;color:#f87171;">
          <ul style="margin:0;padding-left:16px;">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="fgrid c1">
        <div class="fg">
          <label>Unit Name</label>
          <input type="text" name="name"
                 id="editUnitName"
                 maxlength="100"
                 pattern="[A-Za-z\s'\-]+"
                 title="Letters, spaces, hyphens and apostrophes only"
                 required>
        </div>
      </div>
      <div class="ff">
        <button type="button" class="btn bo"
                onclick="resetEditUnitModal(); cm('editUnitM')">Cancel</button>
        <button type="submit" class="btn bp">
          <i class="fas fa-save"></i>Update
        </button>
      </div>
    </form>
  </div>
</div>

{{-- ══ CONFIGURE CERTIFICATE MODAL ══ --}}
<div id="configureCertM" class="mo">
  <div class="md" style="max-width:540px;width:95%;">
    <div class="mh">
      <span class="mt2"><i class="fas fa-certificate" style="color:var(--accent);margin-right:6px;"></i>Certificate Config — <span id="certModalUnitName">Unit</span></span>
      <div class="mc3" onclick="cm('configureCertM')">
        <i class="fas fa-times"></i>
      </div>
    </div>
    <form method="POST" id="certConfigForm" enctype="multipart/form-data">
      @csrf

      <div style="padding:16px 20px;">
        <div style="font-size:11.5px;color:var(--text-dim);margin-bottom:14px;">
          Upload a unique certificate logo and customize the certificate details for this unit.
        </div>

        {{-- CURRENT LOGO & UPLOAD --}}
        <div style="background:var(--card);border:1px solid var(--border);border-radius:10px;padding:14px;margin-bottom:14px;">
          <label style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-dim);display:block;margin-bottom:8px;">
            Certificate Logo
          </label>
          <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
            <div style="width:90px;height:70px;border-radius:8px;background:#ffffff;border:1px solid var(--border);display:flex;align-items:center;justify-content:center;padding:4px;overflow:hidden;flex-shrink:0;">
              <img id="certModalLogoPreview" src="" style="max-width:100%;max-height:100%;object-fit:contain;display:none;">
              <div id="certModalLogoPlaceholder" style="font-size:10px;font-weight:700;color:#14213d;text-align:center;line-height:1.2;">
                🎓<br><span style="font-size:9px;color:var(--text-dim);">Member Net</span>
              </div>
            </div>
            <div style="flex:1;min-width:160px;">
              <input type="file" name="certificate_logo" id="certModalFileInput" accept="image/png,image/jpeg,image/webp"
                     onchange="previewAdminCertLogo(this)" style="font-size:11px;color:var(--text);">
              <div style="font-size:10px;color:var(--text-dim);margin-top:4px;">
                PNG with transparent background recommended (Max 3MB).
              </div>
            </div>
          </div>
          <div id="certModalRemoveLogoBtnWrap" style="margin-top:10px;padding-top:8px;border-top:1px solid var(--border);text-align:right;display:none;">
            <button type="button" class="btn bo bsm" style="color:var(--red);border-color:rgba(239,68,68,0.3);"
                    onclick="removeAdminCertLogo()">
              <i class="fas fa-trash-alt"></i>Remove Logo (Revert to Member Net Default)
            </button>
          </div>
        </div>

        {{-- SEAL TEXT --}}
        <div class="fg" style="margin-bottom:12px;">
          <label style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-dim);display:block;margin-bottom:4px;">
            Seal Text (Optional)
          </label>
          <input type="text" name="certificate_seal_text" id="certModalSealText"
                 placeholder="e.g. Unit Name (Default: Member Net)"
                 maxlength="100"
                 style="width:100%;padding:7px 10px;font-size:12px;border-radius:6px;border:1px solid var(--border);background:var(--card);color:var(--text);">
        </div>

        {{-- SIGNATORIES --}}
        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-dim);margin:14px 0 8px;">
          Certificate Signatories
        </div>

        {{-- Signatory 1 --}}
        <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:6px;padding:10px;margin-bottom:8px;">
          <div style="font-size:11px;font-weight:700;color:var(--text);margin-bottom:6px;">Signatory 1 (President)</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:6px;">
            <input type="text" name="signatory_1_name" id="certModalSig1Name" placeholder="Name (e.g. President Name)"
                   style="width:100%;padding:6px 10px;font-size:11.5px;border-radius:5px;border:1px solid var(--border);background:var(--card);color:var(--text);">
            <input type="text" name="signatory_1_title" id="certModalSig1Title" placeholder="Title (e.g. Unit President)"
                   style="width:100%;padding:6px 10px;font-size:11.5px;border-radius:5px;border:1px solid var(--border);background:var(--card);color:var(--text);">
          </div>
          <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:90px;height:32px;background:#fff;border:1px solid var(--border);border-radius:4px;display:flex;align-items:center;justify-content:center;padding:2px;flex-shrink:0;">
              <img id="certModalSig1Preview" src="" style="max-height:100%;max-width:100%;object-fit:contain;display:none;">
              <span id="certModalSig1Empty" style="font-size:9.5px;color:#888;">No signature</span>
            </div>
            <input type="file" name="signatory_1_signature" accept="image/png,image/jpeg,image/webp"
                   onchange="previewAdminCertSig(this, 'certModalSig1Preview', 'certModalSig1Empty')" style="font-size:10.5px;color:var(--text);">
          </div>
        </div>

        {{-- Signatory 2 --}}
        <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:6px;padding:10px;margin-bottom:8px;">
          <div style="font-size:11px;font-weight:700;color:var(--text);margin-bottom:6px;">Signatory 2 (General Secretary)</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:6px;">
            <input type="text" name="signatory_2_name" id="certModalSig2Name" placeholder="Name (e.g. Secretary Name)"
                   style="width:100%;padding:6px 10px;font-size:11.5px;border-radius:5px;border:1px solid var(--border);background:var(--card);color:var(--text);">
            <input type="text" name="signatory_2_title" id="certModalSig2Title" placeholder="Title (e.g. Unit Gen. Secretary)"
                   style="width:100%;padding:6px 10px;font-size:11.5px;border-radius:5px;border:1px solid var(--border);background:var(--card);color:var(--text);">
          </div>
          <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:90px;height:32px;background:#fff;border:1px solid var(--border);border-radius:4px;display:flex;align-items:center;justify-content:center;padding:2px;flex-shrink:0;">
              <img id="certModalSig2Preview" src="" style="max-height:100%;max-width:100%;object-fit:contain;display:none;">
              <span id="certModalSig2Empty" style="font-size:9.5px;color:#888;">No signature</span>
            </div>
            <input type="file" name="signatory_2_signature" accept="image/png,image/jpeg,image/webp"
                   onchange="previewAdminCertSig(this, 'certModalSig2Preview', 'certModalSig2Empty')" style="font-size:10.5px;color:var(--text);">
          </div>
        </div>

        {{-- Signatory 3 --}}
        <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:6px;padding:10px;margin-bottom:8px;">
          <div style="font-size:11px;font-weight:700;color:var(--text);margin-bottom:6px;">Signatory 3 (Treasurer)</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:6px;">
            <input type="text" name="signatory_3_name" id="certModalSig3Name" placeholder="Name (e.g. Treasurer Name)"
                   style="width:100%;padding:6px 10px;font-size:11.5px;border-radius:5px;border:1px solid var(--border);background:var(--card);color:var(--text);">
            <input type="text" name="signatory_3_title" id="certModalSig3Title" placeholder="Title (e.g. Unit Treasurer)"
                   style="width:100%;padding:6px 10px;font-size:11.5px;border-radius:5px;border:1px solid var(--border);background:var(--card);color:var(--text);">
          </div>
          <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:90px;height:32px;background:#fff;border:1px solid var(--border);border-radius:4px;display:flex;align-items:center;justify-content:center;padding:2px;flex-shrink:0;">
              <img id="certModalSig3Preview" src="" style="max-height:100%;max-width:100%;object-fit:contain;display:none;">
              <span id="certModalSig3Empty" style="font-size:9.5px;color:#888;">No signature</span>
            </div>
            <input type="file" name="signatory_3_signature" accept="image/png,image/jpeg,image/webp"
                   onchange="previewAdminCertSig(this, 'certModalSig3Preview', 'certModalSig3Empty')" style="font-size:10.5px;color:var(--text);">
          </div>
        </div>
      </div>

      <div class="ff" style="display:flex;justify-content:space-between;align-items:center;">
        <a id="certModalPreviewLink" href="#" target="_blank" class="btn bo bsm">
          <i class="fas fa-file-pdf"></i>Preview PDF
        </a>
        <div style="display:flex;gap:8px;">
          <button type="button" class="btn bo" onclick="cm('configureCertM')">Cancel</button>
          <button type="submit" class="btn bp">
            <i class="fas fa-save"></i>Save Certificate
          </button>
        </div>
      </div>
    </form>

    {{-- Form for removing logo --}}
    <form id="adminRemoveLogoForm" method="POST" style="display:none;">
      @csrf
      @method('DELETE')
    </form>
  </div>
</div>

@endsection

@section('scripts')
<script>
let currentCertUnitId = null;

function openCertConfigModal(unit) {
  if (typeof unit === 'number') {
    return;
  }
  const id = unit.id;
  currentCertUnitId = id;
  document.getElementById('certModalUnitName').textContent = unit.name || 'Unit';
  document.getElementById('certConfigForm').action = `{{ url('/admin/units') }}/${id}/certificate`;
  document.getElementById('certModalPreviewLink').href = `{{ url('/admin/units') }}/${id}/certificate/preview`;
  document.getElementById('certModalSealText').value = unit.certificate_seal_text || '';

  // Signatory 1
  document.getElementById('certModalSig1Name').value = unit.signatory_1_name || unit.certificate_president_name || '';
  document.getElementById('certModalSig1Title').value = unit.signatory_1_title || '';
  const sig1Img = document.getElementById('certModalSig1Preview');
  const sig1Empty = document.getElementById('certModalSig1Empty');
  if (unit.signatory_1_signature) {
    sig1Img.src = `{{ asset('storage') }}/${unit.signatory_1_signature}`;
    sig1Img.style.display = 'block';
    sig1Empty.style.display = 'none';
  } else {
    sig1Img.src = '';
    sig1Img.style.display = 'none';
    sig1Empty.style.display = 'block';
  }

  // Signatory 2
  document.getElementById('certModalSig2Name').value = unit.signatory_2_name || unit.certificate_secretary_name || '';
  document.getElementById('certModalSig2Title').value = unit.signatory_2_title || '';
  const sig2Img = document.getElementById('certModalSig2Preview');
  const sig2Empty = document.getElementById('certModalSig2Empty');
  if (unit.signatory_2_signature) {
    sig2Img.src = `{{ asset('storage') }}/${unit.signatory_2_signature}`;
    sig2Img.style.display = 'block';
    sig2Empty.style.display = 'none';
  } else {
    sig2Img.src = '';
    sig2Img.style.display = 'none';
    sig2Empty.style.display = 'block';
  }

  // Signatory 3
  document.getElementById('certModalSig3Name').value = unit.signatory_3_name || '';
  document.getElementById('certModalSig3Title').value = unit.signatory_3_title || '';
  const sig3Img = document.getElementById('certModalSig3Preview');
  const sig3Empty = document.getElementById('certModalSig3Empty');
  if (unit.signatory_3_signature) {
    sig3Img.src = `{{ asset('storage') }}/${unit.signatory_3_signature}`;
    sig3Img.style.display = 'block';
    sig3Empty.style.display = 'none';
  } else {
    sig3Img.src = '';
    sig3Img.style.display = 'none';
    sig3Empty.style.display = 'block';
  }

  document.getElementById('certModalFileInput').value = '';

  const preview = document.getElementById('certModalLogoPreview');
  const logoPlaceholder = document.getElementById('certModalLogoPlaceholder');
  const removeBtnWrap = document.getElementById('certModalRemoveLogoBtnWrap');

  if (unit.certificate_logo) {
    preview.src = `{{ asset('storage') }}/${unit.certificate_logo}`;
    preview.style.display = 'block';
    logoPlaceholder.style.display = 'none';
    removeBtnWrap.style.display = 'block';
  } else {
    preview.src = '';
    preview.style.display = 'none';
    logoPlaceholder.style.display = 'block';
    removeBtnWrap.style.display = 'none';
  }

  om('configureCertM');
}

function previewAdminCertSig(input, previewId, emptyId) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const img = document.getElementById(previewId);
      img.src = e.target.result;
      img.style.display = 'block';
      if (emptyId) document.getElementById(emptyId).style.display = 'none';
    };
    reader.readAsDataURL(input.files[0]);
  }
}

function previewAdminCertLogo(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const img = document.getElementById('certModalLogoPreview');
      img.src = e.target.result;
      img.style.display = 'block';
      document.getElementById('certModalLogoPlaceholder').style.display = 'none';
    };
    reader.readAsDataURL(input.files[0]);
  }
}

function removeAdminCertLogo() {
  if (!currentCertUnitId) return;
  if (confirm('Remove custom logo and revert this unit to the default central logo?')) {
    const form = document.getElementById('adminRemoveLogoForm');
    form.action = `{{ url('/admin/units') }}/${currentCertUnitId}/certificate/logo`;
    form.submit();
  }
}

// ── Reset "Add Unit" modal: clears stale error banner + inputs ──
function resetAddUnitModal() {
  const errBox = document.getElementById('addUnitError');
  if (errBox) errBox.remove();

  const name = document.getElementById('addUnitName');
  if (name) name.value = '';
}

// ── Reset "Edit Unit" modal: clears stale error banner ──
function resetEditUnitModal() {
  const errBox = document.getElementById('editUnitError');
  if (errBox) errBox.remove();
}

function editUnit(id, name) {
  resetEditUnitModal();
  document.getElementById('editUnitId').value   = id;
  document.getElementById('editUnitName').value = name;
  om('editUnitM');
}

@if ($errors->any())
  document.addEventListener('DOMContentLoaded', function () {
    @if (old('form') === 'edit')
      document.getElementById('editUnitId').value   = '{{ old('id') }}';
      om('editUnitM');
    @else
      om('addUnitM');
    @endif
  });
@endif
</script>
@endsection