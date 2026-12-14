@extends('layouts.app')

@section('title', 'Pengaturan Ongkos Kirim')

@section('content')
<div class="grid grid-2" style="align-items:start;">
  <!-- Form tambah tarif area -->
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Tambah Tarif Ongkir Area</h3>
        <p style="font-size:13px; color:var(--text-muted); margin-top:4px;">
          Tarif area dipakai saat nama kabupaten/kota tujuan mengandung kata kunci di bawah.
        </p>
      </div>
    </div>

    <form method="POST" action="{{ route('settings.shipping.store') }}">
      @csrf
      <div class="form-group">
        <label class="form-label" for="area_name">Nama Area *</label>
        <input type="text" id="area_name" name="area_name" class="form-control" value="{{ old('area_name') }}" placeholder="cth. Kota Semarang" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="regency_keyword">Kata Kunci Kabupaten/Kota *</label>
        <input type="text" id="regency_keyword" name="regency_keyword" class="form-control" value="{{ old('regency_keyword') }}" placeholder="cth. KOTA SEMARANG" required>
        <small style="color:var(--text-muted); font-size:12px; display:block; margin-top:4px;">
          Pencocokan tidak membedakan huruf besar/kecil dan mendukung sebagian nama.
        </small>
      </div>

      <div class="form-group">
        <label class="form-label" for="biaya_kirim">Biaya Kirim (Rp) *</label>
        <input type="text" id="biaya_kirim" name="biaya_kirim" class="form-control rupiah-input" inputmode="numeric" value="{{ old('biaya_kirim', '15.000') }}" placeholder="15.000" required>
      </div>

      <div class="form-group">
        <label style="display:flex; align-items:center; gap:8px; font-size:14px;">
          <input type="hidden" name="is_active" value="0">
          <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
          Aktif
        </label>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">Simpan Tarif Area</button>
    </form>
  </div>

  <!-- Tarif nasional default -->
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Tarif Nasional Default</h3>
    </div>
    <form method="POST" action="{{ route('settings.shipping.defaults') }}">
      @csrf
      @method('PUT')

      <div class="form-group">
        <label class="form-label" for="default_shipping_area">Nama Area Default *</label>
        <input type="text" id="default_shipping_area" name="default_shipping_area" class="form-control" value="{{ old('default_shipping_area', $defaultArea) }}" required>
        <small style="color:var(--text-muted); font-size:12px; display:block; margin-top:4px;">
          Digunakan untuk wilayah di luar daftar tarif area khusus.
        </small>
      </div>

      <div class="form-group">
        <label class="form-label" for="default_shipping_cost">Biaya Kirim Nasional (Rp) *</label>
        <input type="text" id="default_shipping_cost" name="default_shipping_cost" class="form-control rupiah-input" inputmode="numeric" value="{{ old('default_shipping_cost', number_format($defaultCost, 0, ',', '.')) }}" required>
        <small style="color:var(--text-muted); font-size:12px; display:block; margin-top:4px;">
          Tidak pernah boleh Rp 0 agar tidak ada celah ongkir gratis di luar area layanan.
        </small>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">Simpan Tarif Nasional</button>
    </form>
  </div>
</div>

<!-- Batasan wilayah pengiriman -->
<div class="card" style="margin-top:24px;">
  <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
    <div>
      <h3 class="card-title">Batasan Wilayah Pengiriman</h3>
      <p style="font-size:13px; color:var(--text-muted); margin-top:4px;">
        Nonaktifkan provinsi atau kabupaten/kota yang belum terjangkau. Wilayah nonaktif disembunyikan dari pilihan alamat pelanggan dan ditolak saat checkout.
      </p>
    </div>
    <form method="POST" action="{{ route('settings.shipping.wilayah.reset') }}" onsubmit="return confirm('Aktifkan kembali seluruh wilayah pengiriman?')">
      @csrf
      <button type="submit" class="btn btn-sm btn-secondary">Aktifkan Semua Wilayah</button>
    </form>
  </div>

  <div style="padding:16px;">
    <div id="wilayah-status" style="display:none; margin-bottom:12px; padding:10px 14px; border-radius:10px; font-size:13px;"></div>

    <input type="text" id="wilayah-search" class="form-control" placeholder="Cari provinsi..."
      style="max-width:320px; margin-bottom:12px;" oninput="filterProvinces(this.value)">

    <div id="province-list" style="display:grid; grid-template-columns:repeat(auto-fill,minmax(270px,1fr)); gap:8px; max-height:420px; overflow-y:auto; padding-right:4px;">
      @foreach($provinces as $province)
        @php
          $provinceId = (string) ($province['id'] ?? '');
          $provinceName = (string) ($province['name'] ?? '');
          $isBlocked = \App\Models\ShippingRestriction::provinceBlockedIn($blockedShipping, $provinceId, $provinceName);
        @endphp
        <div class="wilayah-row" data-name="{{ strtoupper($provinceName) }}"
          style="display:flex; align-items:center; justify-content:space-between; gap:8px; padding:8px 10px; border:1px solid var(--border-color); border-radius:10px;">
          <label style="display:flex; align-items:center; gap:8px; font-size:13px; cursor:pointer; margin:0;">
            <input type="checkbox" class="wilayah-check" @checked(!$isBlocked)
              onchange="toggleWilayah('province', @js($provinceId), @js($provinceName), null, null, this)">
            <span>{{ $provinceName }}</span>
          </label>
          <button type="button" class="btn btn-sm btn-secondary" style="padding:2px 8px; font-size:11px;"
            onclick="openRegencies(@js($provinceId), @js($provinceName))">Kab/Kota</button>
        </div>
      @endforeach
    </div>

    <div id="regency-panel" style="display:none; margin-top:16px; border-top:1px dashed var(--border-color); padding-top:16px;">
      <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:10px;">
        <h4 id="regency-title" style="font-size:14px; font-weight:700;"></h4>
        <button type="button" class="btn btn-sm btn-secondary" onclick="closeRegencies()">Tutup</button>
      </div>
      <p id="regency-note" style="display:none; font-size:12px; color:var(--text-muted); margin-bottom:10px;"></p>
      <div id="regency-list" style="display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:8px; max-height:360px; overflow-y:auto;"></div>
    </div>
  </div>
</div>

<!-- Daftar tarif -->
<div class="card" style="margin-top:24px;">
  <div class="card-header">
    <h3 class="card-title">Daftar Tarif Ongkir Area ({{ $rates->count() }})</h3>
  </div>

  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Nama Area</th>
          <th>Kata Kunci</th>
          <th>Biaya Kirim</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse($rates as $rate)
          <tr>
            <td><strong>{{ $rate->area_name }}</strong></td>
            <td><code>{{ $rate->regency_keyword }}</code></td>
            <td>Rp {{ number_format($rate->biaya_kirim, 0, ',', '.') }}</td>
            <td>
              <span class="badge {{ $rate->is_active ? 'badge-success' : 'badge-danger' }}">
                {{ $rate->is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </td>
            <td>
              <div style="display:flex; gap:6px; flex-wrap:wrap;">
                <form method="POST" action="{{ route('settings.shipping.toggle', $rate->id) }}">
                  @csrf
                  <button type="submit" class="btn btn-sm {{ $rate->is_active ? 'btn-secondary' : 'btn-success' }}">
                    {{ $rate->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                  </button>
                </form>
                <button type="button" class="btn btn-sm btn-secondary"
                  onclick="openEditRate({{ $rate->id }}, @js($rate->area_name), @js($rate->regency_keyword), {{ (int) $rate->biaya_kirim }}, {{ $rate->is_active ? 1 : 0 }})">
                  Edit
                </button>
                <form method="POST" action="{{ route('settings.shipping.destroy', $rate->id) }}" onsubmit="return confirm('Hapus tarif {{ $rate->area_name }}?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5" style="text-align:center; color:var(--text-muted); padding:30px;">
              Belum ada tarif area khusus. Seluruh wilayah akan memakai tarif nasional default.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Edit -->
<div id="editRateModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.6); z-index:9999; align-items:center; justify-content:center; padding:20px;">
  <div class="card" style="width:100%; max-width:480px; margin:0;">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
      <h3 class="card-title">Edit Tarif Ongkir</h3>
      <button type="button" onclick="closeEditRate()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--text-main);">&times;</button>
    </div>
    <form method="POST" id="editRateForm">
      @csrf
      @method('PUT')

      <div class="form-group">
        <label class="form-label">Nama Area *</label>
        <input type="text" name="area_name" id="edit_area_name" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Kata Kunci *</label>
        <input type="text" name="regency_keyword" id="edit_regency_keyword" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Biaya Kirim (Rp) *</label>
        <input type="text" name="biaya_kirim" id="edit_biaya_kirim" class="form-control rupiah-input" inputmode="numeric" required>
      </div>
      <div class="form-group">
        <label style="display:flex; align-items:center; gap:8px; font-size:14px;">
          <input type="hidden" name="is_active" value="0">
          <input type="checkbox" name="is_active" id="edit_is_active" value="1">
          Aktif
        </label>
      </div>

      <div style="display:flex; gap:10px; margin-top:20px;">
        <button type="button" class="btn btn-secondary" onclick="closeEditRate()" style="flex:1;">Batal</button>
        <button type="submit" class="btn btn-primary" style="flex:1;">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>
@endsection

@section('scripts')
<script>
  function formatRupiah(value) {
    const digits = String(value || '').replace(/[^0-9]/g, '');
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  document.querySelectorAll('.rupiah-input').forEach(function (input) {
    input.addEventListener('input', function () {
      const pos = this.selectionStart;
      const before = this.value.length;
      this.value = formatRupiah(this.value);
      const after = this.value.length;
      try { this.setSelectionRange(pos + (after - before), pos + (after - before)); } catch (e) {}
    });
  });

  function openEditRate(id, area, keyword, cost, active) {
    document.getElementById('editRateForm').action = "{{ url('settings/ongkir') }}/" + id;
    document.getElementById('edit_area_name').value = area;
    document.getElementById('edit_regency_keyword').value = keyword;
    document.getElementById('edit_biaya_kirim').value = formatRupiah(cost);
    document.getElementById('edit_is_active').checked = !!active;

    const modal = document.getElementById('editRateModal');
    modal.style.display = 'flex';
  }

  function closeEditRate() {
    document.getElementById('editRateModal').style.display = 'none';
  }

  // ─── Batasan Wilayah Pengiriman ───
  const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const WILAYAH_TOGGLE_URL = "{{ route('settings.shipping.wilayah.toggle') }}";
  const WILAYAH_REGENCY_URL = "{{ url('settings/ongkir/wilayah') }}";

  function showWilayahStatus(message, type) {
    const el = document.getElementById('wilayah-status');
    if (!el) return;
    const styles = {
      success: { bg: '#ecfdf5', color: '#047857', border: '#a7f3d0' },
      error:   { bg: '#fef2f2', color: '#b91c1c', border: '#fecaca' }
    };
    const s = styles[type] || styles.success;
    el.style.display = 'block';
    el.style.background = s.bg;
    el.style.color = s.color;
    el.style.border = '1px solid ' + s.border;
    el.textContent = message;
  }

  async function toggleWilayah(scope, provinceId, provinceName, regencyId, regencyName, checkbox) {
    const previous = checkbox.checked;
    checkbox.disabled = true;

    try {
      const res = await fetch(WILAYAH_TOGGLE_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN
        },
        body: JSON.stringify({
          scope: scope,
          province_id: provinceId,
          province_name: provinceName,
          regency_id: regencyId,
          regency_name: regencyName
        })
      });
      const data = await res.json().catch(() => ({}));

      if (!res.ok) throw new Error(data.message || 'Gagal menyimpan perubahan wilayah.');

      checkbox.checked = !data.blocked;
      showWilayahStatus(data.message || 'Perubahan disimpan.', 'success');

      const panel = document.getElementById('regency-panel');
      if (panel && panel.dataset.provinceId === String(provinceId)) {
        openRegencies(provinceId, provinceName);
      }
    } catch (e) {
      checkbox.checked = previous;
      showWilayahStatus(e.message, 'error');
    } finally {
      checkbox.disabled = false;
    }
  }

  async function openRegencies(provinceId, provinceName) {
    const panel = document.getElementById('regency-panel');
    const list = document.getElementById('regency-list');
    const title = document.getElementById('regency-title');
    const note = document.getElementById('regency-note');
    if (!panel || !list) return;

    panel.style.display = 'block';
    panel.dataset.provinceId = String(provinceId);
    title.textContent = 'Kabupaten/Kota di ' + provinceName;
    note.style.display = 'none';
    list.innerHTML = '<span style="font-size:13px;color:var(--text-muted);">Memuat data kabupaten/kota...</span>';

    try {
      const res = await fetch(WILAYAH_REGENCY_URL + '/' + encodeURIComponent(provinceId) + '/regencies', {
        headers: { 'Accept': 'application/json' }
      });
      if (!res.ok) throw new Error('Gagal memuat kabupaten/kota.');

      const data = await res.json();

      if (data.province_blocked) {
        note.style.display = 'block';
        note.textContent = 'Provinsi ini dinonaktifkan. Seluruh kabupaten/kota otomatis tidak dilayani sampai provinsinya diaktifkan.';
      }

      list.innerHTML = '';
      if (!data.regencies || data.regencies.length === 0) {
        list.innerHTML = '<span style="font-size:13px;color:var(--text-muted);">Tidak ada data kabupaten/kota.</span>';
        return;
      }

      data.regencies.forEach(function (regency) {
        const row = document.createElement('label');
        row.style.cssText = 'display:flex;align-items:center;gap:8px;padding:8px 10px;border:1px solid var(--border-color);border-radius:10px;font-size:13px;cursor:pointer;margin:0;';

        const cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.checked = !regency.blocked;
        cb.disabled = !!data.province_blocked;
        cb.addEventListener('change', function () {
          toggleWilayah('regency', provinceId, provinceName, regency.id, regency.name, cb);
        });

        const span = document.createElement('span');
        span.textContent = regency.name;

        row.appendChild(cb);
        row.appendChild(span);
        list.appendChild(row);
      });
    } catch (e) {
      list.innerHTML = '';
      showWilayahStatus(e.message, 'error');
    }
  }

  function closeRegencies() {
    const panel = document.getElementById('regency-panel');
    if (panel) {
      panel.style.display = 'none';
      panel.dataset.provinceId = '';
    }
  }

  function filterProvinces(keyword) {
    const q = String(keyword || '').trim().toUpperCase();
    document.querySelectorAll('#province-list .wilayah-row').forEach(function (row) {
      row.style.display = (!q || (row.dataset.name || '').includes(q)) ? 'flex' : 'none';
    });
  }
</script>
@endsection
