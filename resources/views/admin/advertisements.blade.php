@extends('layouts.admin')
@section('title', 'Advertisements')
@section('page_title', 'Advertisements Management')

@section('content')

  {{-- ── KPI SUMMARY ── --}}
  <div class="sg">
    <div class="sc">
      <div class="st">
        <div class="si" style="background:rgba(79,142,247,0.15);color:var(--accent-2);"><i class="fas fa-bullhorn"></i></div>
      </div>
      <div class="sv">{{ $totalCount }}</div>
      <div class="sl2">Total Advertisements</div>
    </div>

    <div class="sc">
      <div class="st">
        <div class="si" style="background:rgba(52,211,153,0.15);color:var(--green);"><i class="fas fa-check-circle"></i></div>
        <span class="str" style="background:rgba(52,211,153,0.15);color:var(--green);">Live</span>
      </div>
      <div class="sv" style="color:var(--green);">{{ $activeCount }}</div>
      <div class="sl2">Active &amp; Valid Ads</div>
    </div>

    <div class="sc">
      <div class="st">
        <div class="si" style="background:rgba(248,113,113,0.15);color:var(--red);"><i class="fas fa-pause-circle"></i></div>
      </div>
      <div class="sv" style="color:var(--red);">{{ $inactiveCount }}</div>
      <div class="sl2">Inactive / Expired Ads</div>
    </div>
  </div>

  {{-- ── ADVERTISEMENTS TABLE ── --}}
  <div class="card">
    <div class="ch" style="flex-wrap:wrap;gap:10px;">
      <div class="ct"><i class="fas fa-bullhorn"></i> All Advertisements ({{ $totalCount }})</div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <select id="adStatusFilter" onchange="filterAds()" style="padding:5px 8px;border-radius:6px;border:1px solid var(--border);font-size:12px;">
          <option value="">All Status</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
          <option value="expired">Expired</option>
        </select>
        <input type="text" id="adSearch" placeholder="Search title, advertiser..." oninput="filterAds()"
               style="padding:5px 10px;border-radius:6px;border:1px solid var(--border);font-size:12px;min-width:200px;">
        <button class="btn bp bsm" onclick="om('addAdM')">
          <i class="fas fa-plus"></i> Add Advertisement
        </button>
      </div>
    </div>

    <div class="tw">
      <table id="adsTable" style="min-width:920px;">
        <thead>
          <tr>
            <th>Image</th>
            <th>Title &amp; Description</th>
            <th>Advertiser</th>
            <th>Redirect URL</th>
            <th>Valid Until</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @php $today = now()->toDateString(); @endphp
          @forelse($advertisements as $ad)
            @php
              $isExpired = $ad->valid_until && $ad->valid_until->toDateString() < $today;
              $statusKey = !$ad->is_active ? 'inactive' : ($isExpired ? 'expired' : 'active');
            @endphp
            <tr data-status="{{ $statusKey }}"
                data-search="{{ strtolower($ad->title . ' ' . $ad->advertiser_name . ' ' . ($ad->description ?? '')) }}">
              <td>
                @if($ad->image_url)
                  <img src="{{ $ad->image_url }}" alt="{{ $ad->title }}"
                       style="width:54px;height:38px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                @else
                  <div style="width:54px;height:38px;border-radius:6px;border:1px dashed var(--border);display:flex;align-items:center;justify-content:center;color:var(--text-dim);font-size:12px;">
                    <i class="fas fa-image"></i>
                  </div>
                @endif
              </td>
              <td style="white-space:normal;min-width:220px;">
                <strong>{{ $ad->title }}</strong>
                @if($ad->description)
                  <div style="font-size:11px;color:var(--text-dim);margin-top:2px;">{{ \Illuminate\Support\Str::limit($ad->description, 90) }}</div>
                @endif
              </td>
              <td>{{ $ad->advertiser_name }}</td>
              <td>
                @if($ad->redirect_url)
                  <a href="{{ $ad->redirect_url }}" target="_blank" rel="noopener" style="color:var(--accent-2);font-size:12px;">
                    {{ \Illuminate\Support\Str::limit($ad->redirect_url, 32) }} <i class="fas fa-external-link-alt" style="font-size:10px;"></i>
                  </a>
                @else
                  <span style="color:var(--text-dim);">—</span>
                @endif
              </td>
              <td>{{ $ad->valid_until ? $ad->valid_until->format('d M Y') : 'No Expiry' }}</td>
              <td>
                @if($statusKey === 'active')
                  <span class="badge" style="background:rgba(52,211,153,0.15);color:var(--green);">Active</span>
                @elseif($statusKey === 'expired')
                  <span class="badge" style="background:rgba(245,158,11,0.15);color:#d97706;">Expired</span>
                @else
                  <span class="badge" style="background:rgba(248,113,113,0.15);color:var(--red);">Inactive</span>
                @endif
              </td>
              <td style="text-align:right;">
                <div style="display:inline-flex;gap:6px;">
                  <form method="POST" action="{{ route('admin.advertisements.toggle') }}" style="display:inline;">
                    @csrf
                    <input type="hidden" name="id" value="{{ $ad->id }}">
                    <button type="submit" class="btn bo bsm" title="{{ $ad->is_active ? 'Deactivate' : 'Activate' }}">
                      <i class="fas {{ $ad->is_active ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                    </button>
                  </form>
                  <button type="button" class="btn bo bsm" onclick='openEditAd(@json($ad))' title="Edit">
                    <i class="fas fa-edit"></i>
                  </button>
                  <form method="POST" action="{{ route('admin.advertisements.delete') }}"
                        onsubmit="return confirm('Delete this advertisement?')">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="id" value="{{ $ad->id }}">
                    <button type="submit" class="btn bo bsm" style="color:var(--red);" title="Delete">
                      <i class="fas fa-trash"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" style="text-align:center;color:var(--text-dim);">No advertisements added yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  {{-- ── MODAL: ADD ADVERTISEMENT ── --}}
  <div class="mo" id="addAdM">
    <div class="md" style="width:560px;">
      <div class="mh">
        <span class="mt2">Add Advertisement</span>
        <button type="button" class="mc3" onclick="cm('addAdM')"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="{{ route('admin.advertisements.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="fgrid">
          <div class="fg s2">
            <label>Title *</label>
            <input type="text" name="title" required placeholder="e.g. Commercial Kitchen Equipment Sale">
          </div>
          <div class="fg s2">
            <label>Advertiser Name *</label>
            <input type="text" name="advertiser_name" required placeholder="e.g. Metro Kitchen Supplies">
          </div>
          <div class="fg s2">
            <label>Description</label>
            <textarea name="description" rows="3" placeholder="e.g. Flat 20% off for MemberNet registered caterers."></textarea>
          </div>
          <div class="fg">
            <label>Upload Image (JPG, PNG, WEBP)</label>
            <input type="file" name="image" accept="image/*">
          </div>
          <div class="fg">
            <label>Or Image URL</label>
            <input type="url" name="image_url" placeholder="https://example.com/ads/banner.jpg">
          </div>
          <div class="fg">
            <label>Redirect URL</label>
            <input type="url" name="redirect_url" placeholder="https://example.com">
          </div>
          <div class="fg">
            <label>Valid Until</label>
            <input type="date" name="valid_until">
          </div>
          <div class="fg s2">
            <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;text-transform:none;letter-spacing:0;font-size:12px;font-weight:600;color:var(--text);">
              <input type="checkbox" name="is_active" id="addAdActive" value="1" checked style="width:16px;height:16px;margin:0;accent-color:var(--accent);">
              Active (visible in mobile app)
            </label>
          </div>
        </div>
        <div class="ff">
          <button type="button" class="btn bo" onclick="cm('addAdM')">Cancel</button>
          <button type="submit" class="btn bp"><i class="fas fa-save"></i> Save Advertisement</button>
        </div>
      </form>
    </div>
  </div>

  {{-- ── MODAL: EDIT ADVERTISEMENT ── --}}
  <div class="mo" id="editAdM">
    <div class="md" style="width:560px;">
      <div class="mh">
        <span class="mt2">Edit Advertisement</span>
        <button type="button" class="mc3" onclick="cm('editAdM')"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="{{ route('admin.advertisements.update') }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="id" id="editAdId">
        <div class="fgrid">
          <div class="fg s2">
            <label>Title *</label>
            <input type="text" name="title" id="editAdTitle" required>
          </div>
          <div class="fg s2">
            <label>Advertiser Name *</label>
            <input type="text" name="advertiser_name" id="editAdAdvertiser" required>
          </div>
          <div class="fg s2">
            <label>Description</label>
            <textarea name="description" id="editAdDesc" rows="3"></textarea>
          </div>
          <div class="fg">
            <label>Replace Image (Upload)</label>
            <input type="file" name="image" accept="image/*">
          </div>
          <div class="fg">
            <label>Or Image URL</label>
            <input type="url" name="image_url" id="editAdImageUrl" placeholder="https://example.com/ads/banner.jpg">
          </div>
          <div class="fg">
            <label>Redirect URL</label>
            <input type="url" name="redirect_url" id="editAdRedirect">
          </div>
          <div class="fg">
            <label>Valid Until</label>
            <input type="date" name="valid_until" id="editAdValidUntil">
          </div>
          <div class="fg s2">
            <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;text-transform:none;letter-spacing:0;font-size:12px;font-weight:600;color:var(--text);">
              <input type="checkbox" name="is_active" id="editAdActive" value="1" style="width:16px;height:16px;margin:0;accent-color:var(--accent);">
              Active (visible in mobile app)
            </label>
          </div>
        </div>
        <div class="ff">
          <button type="button" class="btn bo" onclick="cm('editAdM')">Cancel</button>
          <button type="submit" class="btn bp"><i class="fas fa-save"></i> Update Advertisement</button>
        </div>
      </form>
    </div>
  </div>

@endsection

@section('scripts')
<script>
  function openEditAd(ad) {
    document.getElementById('editAdId').value = ad.id;
    document.getElementById('editAdTitle').value = ad.title || '';
    document.getElementById('editAdAdvertiser').value = ad.advertiser_name || '';
    document.getElementById('editAdDesc').value = ad.description || '';
    document.getElementById('editAdRedirect').value = ad.redirect_url || '';
    document.getElementById('editAdValidUntil').value = (ad.valid_until || '').substring(0, 10);
    document.getElementById('editAdActive').checked = !!ad.is_active;
    const img = ad.image || '';
    document.getElementById('editAdImageUrl').value = (img.startsWith('http://') || img.startsWith('https://')) ? img : '';
    om('editAdM');
  }

  function filterAds() {
    const status = document.getElementById('adStatusFilter').value;
    const q = document.getElementById('adSearch').value.toLowerCase().trim();
    document.querySelectorAll('#adsTable tbody tr[data-status]').forEach(tr => {
      const matchStatus = !status || tr.dataset.status === status;
      const matchSearch = !q || tr.dataset.search.includes(q);
      tr.style.display = (matchStatus && matchSearch) ? '' : 'none';
    });
  }
</script>
@endsection
