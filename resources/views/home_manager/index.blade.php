@extends('layouts.app')

@section('title', 'CMS Tentang Kami & Artikel')

@section('content')
@php
  $iconOptions = [
    'bi-building-check'   => 'Gedung / Profil',
    'bi-eye-fill'         => 'Mata / Visi',
    'bi-bullseye'         => 'Target / Misi',
    'bi-shield-check'     => 'Perisai / Garansi',
    'bi-award-fill'       => 'Penghargaan / Mutu',
    'bi-tools'            => 'Workshop / Teknis',
    'bi-lightbulb-fill'   => 'Lampu / Ide & Tips',
    'bi-type-bold'        => 'Tipografi / Huruf Timbul',
    'bi-journal-richtext' => 'Artikel & Panduan',
    'bi-stars'            => 'Bintang / Hero',
    'bi-geo-alt-fill'     => 'Lokasi / Peta',
  ];

  $tabItems = match ($activeTab) {
    'article'  => $articleItems,
    'hero'     => $heroItems,
    'location' => $locationItems,
    default    => $aboutItems,
  };

  $tabTitle = match ($activeTab) {
    'article'  => 'Artikel & Panduan',
    'hero'     => 'Hero Landing Page',
    'location' => 'Lokasi & Peta',
    default    => 'Halaman Tentang Kami',
  };
@endphp

<!-- Info Transformasi Modul & Shortcut Preview -->
<div class="card" style="margin-bottom:20px; border-left:4px solid var(--primary); background:linear-gradient(135deg, rgba(37,99,235,0.04), rgba(124,58,237,0.03));">
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
    <div style="flex:1; min-width:260px;">
      <div style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.6px; color:var(--primary); margin-bottom:4px;">
        <i class="bi bi-file-earmark-richtext-fill"></i> CMS Halaman Website
      </div>
      <h2 style="font-size:18px; font-weight:800; margin:0 0 4px;">Kelola Halaman Tentang Kami & Artikel</h2>
      <p style="font-size:13px; color:var(--text-muted); margin:0;">
        Modul Landing Page Manager kini difokuskan menjadi CMS terstruktur untuk halaman <strong>Tentang Kami</strong> dan <strong>Artikel</strong>, sementara section Hero utama tetap dapat disesuaikan pada tab Hero.
      </p>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a href="{{ route('tentang_kami') }}" target="_blank" class="btn btn-sm btn-secondary">
        <i class="bi bi-box-arrow-up-right"></i> Lihat Halaman Tentang Kami
      </a>
      <a href="{{ route('artikel') }}" target="_blank" class="btn btn-sm btn-primary">
        <i class="bi bi-journal-text"></i> Lihat Halaman Artikel
      </a>
    </div>
  </div>
</div>

<!-- Tab Navigasi CMS -->
<div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:20px;">
  <a href="{{ route('home_manager.index', ['tab' => 'about']) }}"
     class="btn {{ $activeTab === 'about' ? 'btn-primary' : 'btn-secondary' }}"
     style="display:inline-flex; align-items:center; gap:8px;">
    <i class="bi bi-info-circle-fill"></i> Tentang Kami
    <span class="badge" style="background:rgba(255,255,255,0.2); color:inherit;">{{ $aboutItems->count() }}</span>
  </a>
  <a href="{{ route('home_manager.index', ['tab' => 'article']) }}"
     class="btn {{ $activeTab === 'article' ? 'btn-primary' : 'btn-secondary' }}"
     style="display:inline-flex; align-items:center; gap:8px;">
    <i class="bi bi-journal-richtext"></i> Artikel & Panduan
    <span class="badge" style="background:rgba(255,255,255,0.2); color:inherit;">{{ $articleItems->count() }}</span>
  </a>
  <a href="{{ route('home_manager.index', ['tab' => 'hero']) }}"
     class="btn {{ $activeTab === 'hero' ? 'btn-primary' : 'btn-secondary' }}"
     style="display:inline-flex; align-items:center; gap:8px;">
    <i class="bi bi-stars"></i> Hero Landing
    <span class="badge" style="background:rgba(255,255,255,0.2); color:inherit;">{{ $heroItems->count() }}</span>
  </a>
  <a href="{{ route('home_manager.index', ['tab' => 'location']) }}"
     class="btn {{ $activeTab === 'location' ? 'btn-primary' : 'btn-secondary' }}"
     style="display:inline-flex; align-items:center; gap:8px;">
    <i class="bi bi-geo-alt-fill"></i> Lokasi & Peta
    <span class="badge" style="background:rgba(255,255,255,0.2); color:inherit;">{{ $locationItems->count() }}</span>
  </a>
</div>

<div class="grid grid-2">
  <!-- Form Tambah Konten CMS -->
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Tambah Konten: {{ $tabTitle }}</h3>
    </div>
    <form method="POST" action="{{ route('home_manager.store') }}" enctype="multipart/form-data">
      @csrf
      <input type="hidden" name="section" value="{{ $activeTab }}">

      @if($activeTab !== 'hero' && $activeTab !== 'location')
      <div class="form-group">
        <label class="form-label">
          {{ $activeTab === 'article' ? 'Kategori Artikel' : 'Tipe Blok / Kategori' }}
        </label>
        <input type="text"
               name="category_label"
               class="form-control"
               value="{{ old('category_label') }}"
               placeholder="{{ $activeTab === 'article' ? 'cth. Tips & Panduan, Signage Custom, Perawatan' : 'cth. Profil Utama, Visi, Misi, Komitmen Mutu' }}">
      </div>
      @endif

      <div class="form-group">
        <label class="form-label">
          {{ $activeTab === 'article' ? 'Judul Artikel *' : ($activeTab === 'location' ? 'Nama Lokasi *' : 'Judul Utama *') }}
        </label>
        <input type="text"
               name="title"
               class="form-control"
               value="{{ old('title') }}"
               placeholder="{{ $activeTab === 'article' ? 'cth. Cara Memilih Neon Box Akrilik yang Awet' : ($activeTab === 'hero' ? 'cth. Solusi Neon Box Custom Terbaik' : ($activeTab === 'location' ? 'cth. Cabang & Workshop Kami' : 'cth. Visi & Misi Kafa Advertising')) }}"
               required>
      </div>

      @if($activeTab === 'article')
      <div class="form-group">
        <label class="form-label">Slug URL (Opsional)</label>
        <input type="text" name="slug" class="form-control" value="{{ old('slug') }}" placeholder="otomatis-dari-judul-artikel">
        <small style="color:var(--text-muted); font-size:11px;">Kosongkan untuk generate otomatis dari judul artikel.</small>
      </div>
      @endif

      <div class="form-group">
        <label class="form-label">
          {{ $activeTab === 'article' ? 'Ringkasan / Lead Artikel' : ($activeTab === 'location' ? 'Alamat Lengkap' : 'Sub Judul / Tagline') }}
        </label>
        <input type="text"
               name="subtitle"
               class="form-control"
               value="{{ old('subtitle') }}"
               placeholder="{{ $activeTab === 'article' ? 'Ringkasan singkat yang tampil di daftar artikel...' : ($activeTab === 'location' ? 'cth. Jl. Krajan 02/03, Ploso, Karangtengah, Demak, Jawa Tengah 59553' : 'cth. Spesialis Neon Box & Signage Custom') }}">
      </div>

      <div class="form-group">
        <label class="form-label">
          {{ $activeTab === 'article' ? 'Isi Lengkap Artikel' : ($activeTab === 'location' ? 'URL / Embed Google Maps' : 'Deskripsi / Isi Konten') }}
        </label>
        <textarea name="content"
                  class="form-control"
                  rows="{{ $activeTab === 'article' ? 7 : 4 }}"
                  placeholder="{{ $activeTab === 'article' ? 'Tulis isi artikel di sini. Pisahkan paragraf dengan Enter kosong...' : ($activeTab === 'location' ? 'Tempelkan URL atau kode <iframe> Google Maps (https)...' : 'Tulis isi konten...') }}">{{ old('content') }}</textarea>
      </div>

      @if($activeTab !== 'hero' && $activeTab !== 'location')
      <div class="form-group">
        <label class="form-label">Foto / Cover (JPG, PNG, WEBP max 3MB)</label>
        <input type="file" name="image" class="form-control" accept="image/*" onchange="previewCmsImage(this, 'createPreviewImg', 'createPreviewWrap')">
        <div id="createPreviewWrap" style="margin-top:10px; display:none;">
          <img id="createPreviewImg" src="#" alt="Preview" style="width:140px; height:90px; object-fit:cover; border-radius:10px; border:1px solid var(--border-color);">
        </div>
      </div>
      @endif

      <div class="grid grid-2">
        <div class="form-group">
          <label class="form-label">Ikon Bootstrap</label>
          <select name="icon" class="form-control">
            <option value="">-- Otomatis --</option>
            @foreach($iconOptions as $iconClass => $iconLabel)
              <option value="{{ $iconClass }}" {{ old('icon') === $iconClass ? 'selected' : '' }}>
                {{ $iconLabel }} ({{ $iconClass }})
              </option>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Urutan Tampil</label>
          <input type="number" name="order_index" class="form-control" value="{{ old('order_index') }}" placeholder="Otomatis" min="1">
        </div>
      </div>

      @if($activeTab === 'article')
      <div class="form-group">
        <label class="form-label">Tanggal Publikasi</label>
        <input type="datetime-local" name="published_at" class="form-control" value="{{ old('published_at', now()->format('Y-m-d\TH:i')) }}">
      </div>
      @endif

      <div class="form-group">
        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
          <input type="checkbox" name="is_active" value="1" checked> Publikasikan & Tampilkan di Website
        </label>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">
        <i class="bi bi-save"></i> Simpan Konten {{ $tabTitle }}
      </button>
    </form>
  </div>

  <!-- Daftar Konten CMS -->
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Daftar {{ $tabTitle }} ({{ $tabItems->count() }})</h3>
    </div>

    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Preview</th>
            <th>Judul & Rincian</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($tabItems as $item)
            @php
              $payload = [
                'id'             => $item->id,
                'section'        => $item->section,
                'category_label' => $item->category_label ?? '',
                'title'          => $item->title ?? '',
                'slug'           => $item->slug ?? '',
                'subtitle'       => $item->subtitle ?? '',
                'content'        => $item->content ?? '',
                'icon'           => $item->icon ?? '',
                'order_index'    => $item->order_index ?? 1,
                'is_active'      => (bool) $item->is_active,
                'published_at'   => $item->published_at ? $item->published_at->format('Y-m-d\TH:i') : '',
                'image_url'      => $item->image_url ?? '',
              ];
            @endphp
            <tr>
              <td style="width:68px;">
                @if($item->image_url)
                  <img src="{{ $item->image_url }}" alt="{{ $item->title }}" style="width:56px; height:56px; object-fit:cover; border-radius:10px; border:1px solid var(--border-color);">
                @else
                  <div style="width:56px; height:56px; border-radius:10px; background:var(--primary-light); color:var(--primary); display:flex; align-items:center; justify-content:center; font-size:20px;">
                    <i class="{{ $item->icon_class }}"></i>
                  </div>
                @endif
              </td>
              <td>
                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; margin-bottom:2px;">
                  @if($item->category_label)
                    <span class="badge badge-info" style="font-size:10.5px;">{{ $item->category_label }}</span>
                  @endif
                  <span style="font-size:11px; color:var(--text-muted);">#{{ $item->order_index }}</span>
                </div>
                <strong style="display:block; margin-bottom:2px;">{{ $item->title ?: '-' }}</strong>
                @if($item->section === 'article' && $item->slug)
                  <div style="font-size:11px; color:var(--primary); margin-bottom:2px;">
                    /artikel/{{ $item->slug }}
                  </div>
                @endif
                @if($item->subtitle)
                  <div style="font-size:12px; color:var(--text-muted);">{{ Str::limit($item->subtitle, 75) }}</div>
                @endif
                <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                  {{ Str::limit(strip_tags((string) $item->content), 85) }}
                </div>
              </td>
              <td>
                <form method="POST" action="{{ route('home_manager.toggle', $item->id) }}">
                  @csrf
                  <button type="submit" class="badge {{ $item->is_active ? 'badge-success' : 'badge-danger' }}" style="border:none; cursor:pointer;" title="Klik untuk ubah status">
                    {{ $item->is_active ? 'Aktif' : 'Draft' }}
                  </button>
                </form>
              </td>
              <td>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                  @if($item->section === 'article' && $item->slug && $item->is_active)
                    <a href="{{ route('artikel.detail', $item->slug) }}" target="_blank" class="btn btn-sm btn-secondary" title="Lihat Artikel">
                      <i class="bi bi-eye"></i>
                    </a>
                  @endif
                  <button type="button"
                          class="btn btn-sm btn-secondary"
                          data-item='@json($payload)'
                          onclick="openEditCmsModal(this)"
                          title="Edit Konten">
                    <i class="bi bi-pencil-square"></i>
                  </button>
                  <form method="POST" action="{{ route('home_manager.destroy', $item->id) }}" onsubmit="return confirm('Hapus konten CMS ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                      <i class="bi bi-trash3"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="4" style="text-align:center; color:var(--text-muted); padding:32px;">
                Belum ada konten pada tab <strong>{{ $tabTitle }}</strong>. Tambahkan melalui form di samping.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Edit Konten CMS -->
<div id="editCmsModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:9999; align-items:center; justify-content:center; padding:20px;">
  <div class="card modal-scroll-container" style="width:100%; max-width:600px; background:var(--bg-card); margin:0; border-radius:20px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);">
    <div class="card-header" style="margin-bottom:12px; padding-bottom:12px; border-bottom:1px solid var(--border-color);">
      <h3 class="card-title">Edit Konten CMS</h3>
      <button type="button" onclick="closeEditCmsModal()" style="background:none; border:none; font-size:20px; cursor:pointer; color:var(--text-main);" aria-label="Tutup">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>

    <form id="editCmsForm" method="POST" action="" enctype="multipart/form-data" style="display:flex; flex-direction:column; flex:1; overflow:hidden;">
      @csrf
      @method('PUT')
      <input type="hidden" name="section" id="edit_section">

      <div style="overflow-y:auto; padding-right:4px; max-height:70vh;">
        <div class="form-group" id="editCategoryGroup">
          <label class="form-label">Kategori / Label Blok</label>
          <input type="text" name="category_label" id="edit_category_label" class="form-control">
        </div>

        <div class="form-group">
          <label class="form-label">Judul Utama *</label>
          <input type="text" name="title" id="edit_title" class="form-control" required>
        </div>

        <div class="form-group" id="editSlugGroup">
          <label class="form-label">Slug URL</label>
          <input type="text" name="slug" id="edit_slug" class="form-control">
        </div>

        <div class="form-group">
          <label class="form-label">Sub Judul / Ringkasan</label>
          <input type="text" name="subtitle" id="edit_subtitle" class="form-control">
        </div>

        <div class="form-group">
          <label class="form-label">Deskripsi / Isi Konten</label>
          <textarea name="content" id="edit_content" class="form-control" rows="6"></textarea>
        </div>

        <div class="form-group" id="editImageGroup">
          <label class="form-label">Ganti Foto / Cover (Opsional)</label>
          <input type="file" name="image" class="form-control" accept="image/*" onchange="previewCmsImage(this, 'editPreviewImg', 'editPreviewWrap')">
          <div id="editPreviewWrap" style="margin-top:10px; display:none;">
            <img id="editPreviewImg" src="#" alt="Preview" style="width:140px; height:90px; object-fit:cover; border-radius:10px; border:1px solid var(--border-color);">
            <label style="display:flex; align-items:center; gap:6px; margin-top:8px; font-size:12px; cursor:pointer; color:var(--danger);">
              <input type="checkbox" name="remove_image" id="edit_remove_image" value="1"> Hapus foto saat ini
            </label>
          </div>
        </div>

        <div class="grid grid-2">
          <div class="form-group">
            <label class="form-label">Ikon Bootstrap</label>
            <select name="icon" id="edit_icon" class="form-control">
              <option value="">-- Otomatis --</option>
              @foreach($iconOptions as $iconClass => $iconLabel)
                <option value="{{ $iconClass }}">{{ $iconLabel }} ({{ $iconClass }})</option>
              @endforeach
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Urutan Tampil</label>
            <input type="number" name="order_index" id="edit_order_index" class="form-control" min="1">
          </div>
        </div>

        <div class="form-group" id="editPublishedGroup">
          <label class="form-label">Tanggal Publikasi</label>
          <input type="datetime-local" name="published_at" id="edit_published_at" class="form-control">
        </div>

        <div class="form-group">
          <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
            <input type="checkbox" name="is_active" id="edit_is_active" value="1"> Publikasikan & Tampilkan di Website
          </label>
        </div>
      </div>

      <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:12px; border-top:1px solid var(--border-color); margin-top:8px;">
        <button type="button" class="btn btn-secondary" onclick="closeEditCmsModal()">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>
@endsection

@section('scripts')
<script>
function previewCmsImage(input, imgId, wrapId) {
  const file = input.files && input.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = function(e) {
    const img = document.getElementById(imgId);
    const wrap = document.getElementById(wrapId);
    if (img && wrap) {
      img.src = e.target.result;
      wrap.style.display = 'block';
    }
  };
  reader.readAsDataURL(file);
}

function openEditCmsModal(btn) {
  const item = JSON.parse(btn.dataset.item || '{}');
  document.getElementById('editCmsForm').action = "{{ url('home-manager') }}/" + item.id;
  document.getElementById('edit_section').value = item.section || 'about';
  document.getElementById('edit_category_label').value = item.category_label || '';
  document.getElementById('edit_title').value = item.title || '';
  document.getElementById('edit_slug').value = item.slug || '';
  document.getElementById('edit_subtitle').value = item.subtitle || '';
  document.getElementById('edit_content').value = item.content || '';
  document.getElementById('edit_icon').value = item.icon || '';
  document.getElementById('edit_order_index').value = item.order_index || 1;
  document.getElementById('edit_published_at').value = item.published_at || '';
  document.getElementById('edit_is_active').checked = Boolean(item.is_active);
  document.getElementById('edit_remove_image').checked = false;

  const isArticle = item.section === 'article';
  const isHero = item.section === 'hero';
  const isLocation = item.section === 'location';
  document.getElementById('editCategoryGroup').style.display = (isHero || isLocation) ? 'none' : 'block';
  document.getElementById('editImageGroup').style.display = (isHero || isLocation) ? 'none' : 'block';
  document.getElementById('editSlugGroup').style.display = isArticle ? 'block' : 'none';
  document.getElementById('editPublishedGroup').style.display = isArticle ? 'block' : 'none';

  const previewWrap = document.getElementById('editPreviewWrap');
  const previewImg = document.getElementById('editPreviewImg');
  if (item.image_url) {
    previewImg.src = item.image_url;
    previewWrap.style.display = 'block';
  } else {
    previewWrap.style.display = 'none';
  }

  document.getElementById('editCmsModal').style.display = 'flex';
}

function closeEditCmsModal() {
  document.getElementById('editCmsModal').style.display = 'none';
}
</script>
@endsection
