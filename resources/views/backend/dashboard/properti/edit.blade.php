@extends('backend.dashboard.main')
@section('title', 'Profil & Fasilitas Hunian')
@section('content')
@include('backend.dashboard.partials.summernote-assets')

@php
  $sharedPresets = [
    'Wi-Fi / Internet',
    'Parkir Mobil',
    'Parkir Motor',
    'Dapur Bersama',
    'CCTV 24 Jam',
    'Keamanan / Satpam',
    'Ruang Tamu Bersama',
    'Ruang Jemur',
    'Mesin Cuci Bersama',
    'Kulkas Bersama',
    'Air Minum / Dispenser',
    'Penjaga Kos',
    'Listrik Gratis / Included',
    'Akses Kartu / Smart Lock',
    'Musholla',
  ];
  $currentShared = array_values(array_filter(array_map('trim', explode(',', (string) $kosan->fasilitas))));
  $extraShared   = array_diff($currentShared, $sharedPresets);

  $ppnFormVal = old('ppn_percentage', rtrim(rtrim(number_format($kosan->effective_ppn, 2, '.', ''), '0'), '.'));
  if ($ppnFormVal === '') {
    $ppnFormVal = '0';
  }

  $savedPhotos = $kosan->productImageKosan->sortBy('id')->values();
  $coverImageUrl = $savedPhotos->isNotEmpty()
    ? asset('storage/' . $savedPhotos->first()->image)
    : asset('logo.jpeg');
@endphp

<x-admin.page-header title="Profil &amp; Fasilitas Hunian" description="Atur informasi bangunan, fasilitas bersama, galeri foto, dan pajak sewa.">
  <x-slot:actions>
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-light">
      <i class="bi bi-box-arrow-up-right"></i> Lihat beranda
    </a>
    <a href="{{ route('admin.kamar.index') }}" class="btn btn-light">
      <i class="bi bi-door-open"></i> Kelola kamar
    </a>
  </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
  <div class="container-fluid">
    @include('backend.dashboard.kosan.kamar.partials.alerts')

    <form action="{{ route('admin.properti.update') }}" method="POST" enctype="multipart/form-data" id="formPropertiEdit" data-submit-loading="Menyimpan...">
      @csrf
      @method('PUT')

      <div class="row g-4">
        <div class="col-12 col-lg-8">
          <x-admin.section title="Informasi hunian" description="Nama hunian, lokasi Maps, PPN sewa, dan deskripsi beranda.">
            <div class="jl-form-grid">
              <div class="jl-field span-6">
                <label for="title" class="form-label">Nama hunian <span class="req" aria-hidden="true">*</span></label>
                <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $kosan->title) }}" required>
              </div>

              <div class="jl-field span-6">
                <label for="wilayah" class="form-label">Alamat lengkap</label>
                <input type="text" name="wilayah" id="wilayah" class="form-control" value="{{ old('wilayah', $kosan->wilayah) }}">
              </div>

              <div class="jl-field">
                <label for="gmaps" class="form-label">Tautan Google Maps</label>
                <input type="text" name="gmaps" id="gmaps" class="form-control" value="{{ old('gmaps', $kosan->gmaps) }}" placeholder="https://maps.google.com/...">
                <div class="form-text">Tempel tautan lokasi atau URL embed dari Google Maps.</div>
              </div>

              <div class="jl-field span-6">
                <label for="ppn_percentage" class="form-label d-flex align-items-center gap-2">
                  <span>PPN sewa (%)</span>
                  @if(!auth()->user()->isSuperAdmin())
                    <span class="badge badge-subtle-secondary">Hanya Super Admin</span>
                  @endif
                </label>
                <div class="input-group">
                  <input
                    type="number"
                    name="ppn_percentage"
                    id="ppn_percentage"
                    class="form-control"
                    min="0"
                    max="100"
                    step="0.01"
                    value="{{ $ppnFormVal }}"
                    {{ auth()->user()->isSuperAdmin() ? '' : 'readonly' }}
                  >
                  <span class="input-group-text">%</span>
                </div>
                <div class="form-text">Isi <code>0</code> untuk harga all-in, atau masukkan persentase PPN seperti <code>11</code> atau <code>12</code>.</div>
              </div>

              <div class="jl-field">
                <label for="description" class="form-label">Deskripsi</label>
                <textarea name="description" id="description" class="form-control summernote-editor" rows="4">{{ old('description', $kosan->description) }}</textarea>
                <div class="form-text">Tampil pada bagian Tentang di halaman beranda.</div>
              </div>
            </div>
          </x-admin.section>

          <x-admin.section title="Fasilitas bersama" description="Fasilitas umum yang tersedia untuk seluruh penghuni.">
            <div class="jl-check-grid mb-3">
              @foreach($sharedPresets as $idx => $fas)
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="fasilitas[]" value="{{ $fas }}" id="shared_{{ $idx }}" {{ in_array($fas, $currentShared) ? 'checked' : '' }}>
                  <label class="form-check-label fs-8 cursor-pointer" for="shared_{{ $idx }}">{{ $fas }}</label>
                </div>
              @endforeach
            </div>

            <x-admin.field name="fasilitas_tambahan" label="Fasilitas tambahan" help="Pisahkan dengan koma jika lebih dari satu.">
              <input type="text" name="fasilitas_tambahan" id="fasilitas_tambahan" class="form-control" value="{{ old('fasilitas_tambahan', implode(', ', $extraShared)) }}" placeholder="Contoh: Balkon, Area Santai, Parkir Sepeda">
            </x-admin.field>
          </x-admin.section>

          <x-admin.section title="Foto &amp; video hunian" class="mb-lg-0">
            <x-slot:actions>
              @if($savedPhotos->count() > 0)
                <span class="badge badge-subtle-secondary">{{ $savedPhotos->count() }} foto tersimpan</span>
              @endif
            </x-slot:actions>

            @if($savedPhotos->count() > 0)
              <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <label class="form-label mb-0">Foto tersimpan</label>
                  <span id="propertiDeleteCounter" class="badge badge-subtle-danger d-none">0 foto ditandai hapus</span>
                </div>
                <div class="row g-3">
                  @foreach($savedPhotos as $img)
                    <div class="col-6 col-sm-4 col-md-3">
                      <div class="prop-photo-card border rounded overflow-hidden bg-white h-100 d-flex flex-column">
                        <div class="prop-photo-thumb position-relative">
                          <img src="{{ asset('storage/' . $img->image) }}" alt="{{ $kosan->title }}">
                          @if($loop->first)
                            <span class="prop-primary-badge">Foto Utama</span>
                          @endif
                        </div>
                        <div class="p-2 border-top bg-light d-flex justify-content-between align-items-center mt-auto">
                          <span class="fs-9 text-muted">#{{ $loop->iteration }}</span>
                          <label class="prop-delete-toggle mb-0" for="del_prop_{{ $img->id }}">
                            <input class="prop-delete-checkbox d-none" type="checkbox" name="delete_images[]" value="{{ $img->id }}" id="del_prop_{{ $img->id }}">
                            <span class="prop-delete-label">Hapus</span>
                          </label>
                        </div>
                      </div>
                    </div>
                  @endforeach
                </div>
              </div>
            @endif

            <div class="mb-4">
              <label for="propertiImagesInput" class="form-label">
                Tambah foto hunian
                <span class="text-muted fw-normal">(bisa pilih banyak foto sekaligus)</span>
              </label>

              <input type="file" name="images[]" id="propertiImagesInput" accept="image/jpeg,image/png,image/webp" multiple class="d-none">

              <div class="jl-dropzone prop-dropzone" id="propertiDropzone" tabindex="0" role="button" aria-label="Pilih atau seret foto hunian">
                <div id="propertiPlaceholder">
                  <i class="bi bi-cloud-arrow-up jl-dropzone-icon"></i>
                  <div class="fs-8 fw-semibold text-dark">Klik atau seret beberapa foto ke area ini</div>
                  <small class="text-muted fs-9">JPG, PNG, atau WEBP, maksimal 5 MB per foto.</small>
                </div>

                <div id="propertiPreviewWrap" class="d-none text-start">
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <span class="badge badge-subtle-success" id="propertiCountLabel">0 foto siap diunggah</span>
                    <div class="d-flex align-items-center gap-2">
                      <button type="button" class="btn btn-xs btn-light" id="btnAddMorePropertiImages">
                        <i class="bi bi-plus-lg"></i> Tambah foto lagi
                      </button>
                      <button type="button" class="btn btn-xs btn-light text-danger" id="btnResetPropertiImages">
                        Bersihkan
                      </button>
                    </div>
                  </div>
                  <div class="properti-preview-grid" id="propertiImagesGrid"></div>
                </div>
              </div>

              <div id="propertiUploadError" class="alert alert-danger py-2 px-3 fs-8 mt-2 mb-0 d-none"></div>
              <div class="form-text mt-2">Foto otomatis menyesuaikan ukuran frame beranda. Jika lebih dari 1 foto, beranda berganti slide otomatis.</div>
            </div>

            <div class="pt-4 mt-4 border-top">
              @include('backend.dashboard.kosan.partials-kosan._video_input', [
                'uid' => 'properti_jumala',
                'model' => $kosan,
                'contextLabel' => 'Hunian',
              ])
            </div>
          </x-admin.section>
        </div>

        <div class="col-12 col-lg-4">
          <div class="jl-section properti-sticky-panel">
            <div class="jl-section-body">
              <div class="mb-3">
                <img src="{{ $coverImageUrl }}" alt="{{ $kosan->title }}" class="jl-thumb-lg">
              </div>
              <div class="fw-semibold text-dark fs-6 mb-1">{{ $kosan->title }}</div>
              <p class="fs-8 text-muted mb-3">{{ $kosan->wilayah ?: 'Alamat belum diisi' }}</p>

              <dl class="jl-dl border-top border-bottom py-3 mb-3">
                <div>
                  <dt>Foto galeri</dt>
                  <dd class="fs-8">{{ $savedPhotos->count() }} foto ({{ $savedPhotos->count() > 1 ? 'slide aktif' : 'statis' }})</dd>
                </div>
                <div>
                  <dt>PPN sewa</dt>
                  <dd class="fs-8">{{ $ppnFormVal }}%{{ (float) $ppnFormVal == 0.0 ? ' (all-in)' : '' }}</dd>
                </div>
              </dl>

              <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">
                  <i class="bi bi-check2"></i> Simpan perubahan
                </button>
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-light">
                  <i class="bi bi-box-arrow-up-right"></i> Buka beranda
                </a>
              </div>

              <p class="fs-9 text-muted mt-3 mb-0">Perubahan yang disimpan langsung diterapkan ke halaman beranda.</p>
            </div>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>

@push('styles')
<style>
  @media (min-width: 992px) {
    .properti-sticky-panel { position: sticky; top: 5rem; }
  }
  .prop-photo-card { transition: border-color .15s ease, opacity .15s ease; }
  .prop-photo-thumb { aspect-ratio: 4 / 3; background: var(--gray-100); overflow: hidden; }
  .prop-photo-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .prop-primary-badge {
    position: absolute; top: 8px; left: 8px;
    background: rgba(28, 25, 23, .82); color: #fff;
    font-size: .6875rem; font-weight: 600;
    padding: .15rem .5rem; border-radius: var(--radius-sm);
  }
  .prop-delete-toggle { cursor: pointer; user-select: none; }
  .prop-delete-label {
    display: inline-block; font-size: .75rem; font-weight: 500;
    color: var(--danger-600); border: 1px solid var(--danger-ring);
    background: var(--danger-50); padding: .125rem .5rem; border-radius: var(--radius-sm);
  }
  .prop-photo-card.is-marked-delete { border-color: var(--danger-600) !important; }
  .prop-photo-card.is-marked-delete .prop-photo-thumb img { opacity: .4; filter: grayscale(40%); }
  .prop-photo-card.is-marked-delete .prop-delete-label { background: var(--danger-600); border-color: var(--danger-600); color: #fff; }
  .prop-dropzone { cursor: pointer; }
  .properti-preview-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: .75rem; }
  .prop-queue-card { position: relative; aspect-ratio: 4 / 3; border-radius: var(--radius); overflow: hidden; border: 1px solid var(--border); background: #fff; }
  .prop-queue-card img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .prop-queue-idx { position: absolute; top: 6px; left: 6px; background: rgba(28, 25, 23, .8); color: #fff; font-size: .6875rem; font-weight: 600; padding: .1rem .4rem; border-radius: 4px; }
  .prop-queue-remove {
    position: absolute; top: 6px; right: 6px; width: 22px; height: 22px; border: 0; border-radius: 50%;
    background: rgba(28, 25, 23, .78); color: #fff; font-size: .85rem; line-height: 1;
    display: inline-flex; align-items: center; justify-content: center; cursor: pointer;
  }
  .prop-queue-remove:hover { background: var(--danger-600); }
</style>
@endpush

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const deleteCheckboxes = document.querySelectorAll('.prop-delete-checkbox');
    const deleteCounter = document.getElementById('propertiDeleteCounter');

    function syncDeleteMarks() {
      let checkedCount = 0;
      deleteCheckboxes.forEach(function (checkbox) {
        const card = checkbox.closest('.prop-photo-card');
        const label = checkbox.closest('.prop-delete-toggle')?.querySelector('.prop-delete-label');
        if (checkbox.checked) {
          checkedCount++;
          card?.classList.add('is-marked-delete');
          if (label) label.textContent = 'Batal Hapus';
        } else {
          card?.classList.remove('is-marked-delete');
          if (label) label.textContent = 'Hapus';
        }
      });

      if (deleteCounter) {
        if (checkedCount > 0) {
          deleteCounter.textContent = checkedCount + ' foto ditandai hapus';
          deleteCounter.classList.remove('d-none');
        } else {
          deleteCounter.classList.add('d-none');
        }
      }
    }

    deleteCheckboxes.forEach(cb => cb.addEventListener('change', syncDeleteMarks));
    syncDeleteMarks();

    const fileInput = document.getElementById('propertiImagesInput');
    const dropzone = document.getElementById('propertiDropzone');
    const placeholder = document.getElementById('propertiPlaceholder');
    const previewWrap = document.getElementById('propertiPreviewWrap');
    const previewGrid = document.getElementById('propertiImagesGrid');
    const countLabel = document.getElementById('propertiCountLabel');
    const btnAddMore = document.getElementById('btnAddMorePropertiImages');
    const btnReset = document.getElementById('btnResetPropertiImages');
    const errorBox = document.getElementById('propertiUploadError');

    if (!fileInput || !dropzone || !previewGrid) return;

    const MAX_BYTES = 5 * 1024 * 1024;
    const ALLOWED_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    const queue = new DataTransfer();
    let activeUrls = [];

    function showError(messages) {
      if (!errorBox) return;
      if (!messages.length) {
        errorBox.textContent = '';
        errorBox.classList.add('d-none');
        return;
      }
      errorBox.textContent = messages.join(' ');
      errorBox.classList.remove('d-none');
    }

    function clearObjectUrls() {
      activeUrls.forEach(url => URL.revokeObjectURL(url));
      activeUrls = [];
    }

    function syncInputAndRender() {
      fileInput.files = queue.files;
      clearObjectUrls();
      previewGrid.innerHTML = '';

      const files = Array.from(queue.files);
      if (files.length === 0) {
        previewWrap?.classList.add('d-none');
        placeholder?.classList.remove('d-none');
        if (countLabel) countLabel.textContent = '0 foto siap diunggah';
        return;
      }

      placeholder?.classList.add('d-none');
      previewWrap?.classList.remove('d-none');
      if (countLabel) countLabel.textContent = files.length + ' foto siap diunggah';

      files.forEach(function (file, index) {
        const url = URL.createObjectURL(file);
        activeUrls.push(url);

        const card = document.createElement('div');
        card.className = 'prop-queue-card';

        const img = document.createElement('img');
        img.src = url;
        img.alt = file.name;

        const idxBadge = document.createElement('span');
        idxBadge.className = 'prop-queue-idx';
        idxBadge.textContent = '#' + (index + 1);

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'prop-queue-remove';
        removeBtn.setAttribute('aria-label', 'Hapus foto dari antrean');
        removeBtn.innerHTML = '&times;';
        removeBtn.addEventListener('click', function (ev) {
          ev.stopPropagation();
          removeQueuedIndex(index);
        });

        card.appendChild(img);
        card.appendChild(idxBadge);
        card.appendChild(removeBtn);
        previewGrid.appendChild(card);
      });
    }

    function removeQueuedIndex(targetIndex) {
      const next = new DataTransfer();
      Array.from(queue.files).forEach((file, idx) => {
        if (idx !== targetIndex) next.items.add(file);
      });
      while (queue.items.length > 0) queue.items.remove(0);
      Array.from(next.files).forEach(file => queue.items.add(file));
      syncInputAndRender();
    }

    function appendFiles(fileList) {
      const errors = [];
      const existingKeys = new Set(Array.from(queue.files).map(f => f.name + ':' + f.size + ':' + f.lastModified));

      Array.from(fileList || []).forEach(function (file) {
        const isAllowedType = ALLOWED_TYPES.includes(file.type) || /\.(jpe?g|png|webp)$/i.test(file.name);
        if (!isAllowedType) { errors.push('"' + file.name + '" bukan file JPG, PNG, atau WEBP.'); return; }
        if (file.size > MAX_BYTES) { errors.push('"' + file.name + '" melebihi ukuran maksimal 5 MB.'); return; }
        const key = file.name + ':' + file.size + ':' + file.lastModified;
        if (!existingKeys.has(key)) {
          existingKeys.add(key);
          queue.items.add(file);
        }
      });

      showError(errors);
      syncInputAndRender();
    }

    fileInput.addEventListener('change', function () {
      if (this.files && this.files.length > 0) appendFiles(this.files);
    });

    dropzone.addEventListener('click', function (ev) {
      if (ev.target.closest('button')) return;
      fileInput.click();
    });
    dropzone.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); fileInput.click(); }
    });
    dropzone.addEventListener('dragover', e => { e.preventDefault(); dropzone.classList.add('is-dragover'); });
    dropzone.addEventListener('dragleave', () => dropzone.classList.remove('is-dragover'));
    dropzone.addEventListener('drop', function (ev) {
      ev.preventDefault();
      dropzone.classList.remove('is-dragover');
      if (ev.dataTransfer && ev.dataTransfer.files && ev.dataTransfer.files.length > 0) appendFiles(ev.dataTransfer.files);
    });

    btnAddMore?.addEventListener('click', e => { e.stopPropagation(); fileInput.click(); });
    btnReset?.addEventListener('click', e => {
      e.stopPropagation();
      while (queue.items.length > 0) queue.items.remove(0);
      showError([]);
      syncInputAndRender();
    });

    window.addEventListener('beforeunload', clearObjectUrls);
  });
</script>
@endpush

@endsection
