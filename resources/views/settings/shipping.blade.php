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
</script>
@endsection
