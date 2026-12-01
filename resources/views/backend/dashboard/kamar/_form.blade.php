@include('backend.dashboard.partials.summernote-assets')

@php
  $isEdit = isset($kamar) && $kamar->exists;
  $monthly = $isEdit ? $kamar->monthly_price : null;
  $yearly  = $isEdit ? $kamar->yearly_price : null;

  $defaultFasilitas = [
    'AC',
    'Kamar Mandi Dalam',
    'Water Heater / Air Hangat',
    'Kasur Springbed',
    'Lemari Pakaian',
    'Meja & Kursi Belajar',
    'TV / Smart TV',
    'Wastafel',
    'Balkon Kamar',
    'Jendela / Ventilasi Bagus',
    'Kipas Angin',
    'Kulkas Mini',
  ];

  $existingFasilitas = $isEdit
      ? array_values(array_filter(array_map('trim', explode(',', (string) $kamar->fasilitas))))
      : [];
  $selectedFasilitas = old('fasilitas', $existingFasilitas);
  if (!is_array($selectedFasilitas)) {
      $selectedFasilitas = array_filter(array_map('trim', explode(',', (string) $selectedFasilitas)));
  }
  $customFasilitas = array_diff($existingFasilitas, $defaultFasilitas);
  $extraFasilitasValue = old('fasilitas_tambahan', implode(', ', $customFasilitas));

  $rawMonthlyVal = (float) old('price_bulan', $monthly->price ?? 0);
  $discVal = (float) old('cumulative_discount', $kamar->cumulative_discount ?? ($monthly->discount ?? 0));
  $netPreview = $rawMonthlyVal > 0
      ? ($discVal > 0 ? ($discVal <= 100 ? $rawMonthlyVal * (1 - $discVal / 100) : max(0, $rawMonthlyVal - $discVal)) : $rawMonthlyVal)
      : 0;
@endphp

<div class="row g-4">
  <!-- Kolom Kiri -->
  <div class="col-12 col-lg-8">
    <x-admin.section title="Informasi dasar" icon="bi-info-circle" description="Identitas unit, dimensi ruang, dan keterangan kamar.">
      @if(!$isEdit)
        <div class="jl-inset mb-4">
          <div class="d-flex align-items-center justify-content-between gap-3">
            <div>
              <label class="form-check-label fw-semibold text-dark d-block" for="toggleGenerateMultipleRooms">
                Buat banyak unit kamar sekaligus
              </label>
              <span class="text-muted fs-8">Buat beberapa unit berurutan (misal Kamar 101–105) dengan spesifikasi &amp; tarif sama.</span>
            </div>
            <div class="form-check form-switch m-0">
              <input class="form-check-input cursor-pointer" type="checkbox" id="toggleGenerateMultipleRooms" name="is_multiple_rooms" value="1" {{ old('is_multiple_rooms') ? 'checked' : '' }}>
            </div>
          </div>

          <div id="multipleRoomsOptions" class="{{ old('is_multiple_rooms') ? '' : 'd-none' }} pt-3 mt-3 border-top">
            <div class="jl-form-grid">
              <div class="jl-field span-4">
                <label for="room_prefix" class="form-label">Awalan nama</label>
                <input type="text" name="room_prefix" id="room_prefix" class="form-control form-control-sm" value="{{ old('room_prefix', 'Kamar ') }}">
              </div>
              <div class="jl-field span-4">
                <label for="room_start_number" class="form-label">Nomor mulai</label>
                <input type="number" name="room_start_number" id="room_start_number" class="form-control form-control-sm" value="{{ old('room_start_number', 101) }}" min="1">
              </div>
              <div class="jl-field span-4">
                <label for="room_quantity" class="form-label">Jumlah unit</label>
                <input type="number" name="room_quantity" id="room_quantity" class="form-control form-control-sm" value="{{ old('room_quantity', 3) }}" min="1" max="50">
              </div>
            </div>
            <div class="mt-2 p-2 rounded bg-white border fs-8">
              <span class="text-muted">Pratinjau:</span>
              <span id="previewRoomGeneration" class="badge badge-subtle-gold ms-1">Kamar 101, Kamar 102, Kamar 103</span>
            </div>
          </div>
        </div>
      @endif

      <div class="jl-form-grid">
        <div class="jl-field span-6" id="wrapSingleRoomName">
          <label for="inputSingleRoom" class="form-label">Nama / nomor kamar <span class="req" aria-hidden="true">*</span></label>
          <input
            type="text"
            name="room"
            id="inputSingleRoom"
            class="form-control"
            value="{{ old('room', $kamar->room ?? '') }}"
            placeholder="Contoh: Kamar 101 / Melati 01"
            {{ !$isEdit && old('is_multiple_rooms') ? '' : 'required' }}
          >
        </div>

        <div class="jl-field span-6">
          <label for="tipe_kamar" class="form-label">Tipe kamar</label>
          <input
            type="text"
            name="tipe_kamar"
            id="tipe_kamar"
            list="tipeKamarOptions"
            class="form-control"
            value="{{ old('tipe_kamar', $kamar->tipe_kamar ?? '') }}"
            placeholder="Contoh: Deluxe / Standard / VIP"
          >
          <datalist id="tipeKamarOptions">
            <option value="Standard">
            <option value="Superior">
            <option value="Deluxe">
            <option value="Executive">
            <option value="VIP">
          </datalist>
        </div>

        <div class="jl-field span-6">
          <label for="luas_kamar" class="form-label">Luas kamar</label>
          <input
            type="text"
            name="luas_kamar"
            id="luas_kamar"
            class="form-control"
            value="{{ old('luas_kamar', $kamar->luas_kamar ?? '') }}"
            placeholder="Contoh: 3 x 4 m (12 m²)"
          >
        </div>

        <div class="jl-field span-6">
          <label for="lantai" class="form-label">Lokasi lantai</label>
          <input
            type="text"
            name="lantai"
            id="lantai"
            class="form-control"
            value="{{ old('lantai', $kamar->lantai ?? '') }}"
            placeholder="Contoh: Lantai 1"
          >
        </div>

        <div class="jl-field">
          <label for="description" class="form-label">Deskripsi kamar</label>
          <textarea
            name="description"
            id="description"
            class="form-control summernote-editor"
            rows="4"
            placeholder="Jelaskan kenyamanan, pencahayaan, dan detail kamar..."
          >{{ old('description', $kamar->description ?? '') }}</textarea>
        </div>

        <div class="jl-field">
          <label for="catatan" class="form-label">Informasi tambahan / ketentuan <span class="text-muted fw-normal">(opsional)</span></label>
          <textarea
            name="catatan"
            id="catatan"
            class="form-control"
            rows="2"
            placeholder="Contoh: Listrik token mandiri 1300W, maksimal 1 penghuni per kamar..."
          >{{ old('catatan', $kamar->catatan ?? '') }}</textarea>
        </div>
      </div>
    </x-admin.section>

    <x-admin.section title="Fasilitas kamar" icon="bi-stars" description="Pilih fasilitas yang tersedia di unit kamar ini.">
      <div class="jl-check-grid mb-3">
        @foreach($defaultFasilitas as $idx => $fasName)
          <div class="form-check">
            <input
              class="form-check-input"
              type="checkbox"
              name="fasilitas[]"
              value="{{ $fasName }}"
              id="fas_{{ $idx }}"
              {{ in_array($fasName, $selectedFasilitas) ? 'checked' : '' }}
            >
            <label class="form-check-label fs-8 cursor-pointer" for="fas_{{ $idx }}">
              {{ $fasName }}
            </label>
          </div>
        @endforeach
      </div>

      <x-admin.field name="fasilitas_tambahan" label="Fasilitas tambahan" help="Pisahkan dengan koma jika lebih dari satu.">
        <input
          type="text"
          name="fasilitas_tambahan"
          id="fasilitas_tambahan"
          class="form-control"
          value="{{ $extraFasilitasValue }}"
          placeholder="Contoh: Smart Door Lock, Meja Rias, Lampu Tidur"
        >
      </x-admin.field>
    </x-admin.section>

    <x-admin.section title="Foto &amp; video" icon="bi-images" description="Unggah foto interior dan video tour kamar." class="mb-lg-0">
      @if($isEdit && $kamar->productKamarImageKosan && $kamar->productKamarImageKosan->count() > 0)
        <div class="mb-4">
          <label class="form-label d-block">Foto saat ini ({{ $kamar->productKamarImageKosan->count() }} foto)</label>
          <div class="row g-2.5">
            @foreach($kamar->productKamarImageKosan as $photo)
              <div class="col-6 col-sm-4 col-md-3">
                <div class="border rounded p-1.5 bg-light text-center">
                  <img src="{{ asset('storage/' . $photo->image) }}" alt="Foto {{ $kamar->room }}" class="w-100 rounded object-fit-cover mb-1.5" style="height: 95px;">
                  <div class="form-check form-check-inline m-0">
                    <input class="form-check-input" type="checkbox" name="delete_images[]" value="{{ $photo->id }}" id="del_img_{{ $photo->id }}">
                    <label class="form-check-label fs-8 text-danger fw-medium cursor-pointer" for="del_img_{{ $photo->id }}">Hapus foto</label>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      @endif

      <div class="mb-4">
        <label for="kamarImagesInput" class="form-label">{{ $isEdit ? 'Tambah foto baru' : 'Upload foto kamar' }} <span class="text-muted fw-normal">(JPG, PNG, WEBP · multi-foto)</span></label>
        <div class="jl-dropzone cursor-pointer" id="kamarImagesDropzone" tabindex="0" role="button" aria-label="Pilih atau seret foto kamar ke sini">
          <input type="file" name="images[]" id="kamarImagesInput" class="d-none" accept="image/*" multiple>
          <div id="kamarImagesPlaceholder">
            <i class="bi bi-cloud-arrow-up jl-dropzone-icon"></i>
            <div class="fs-8 fw-semibold text-dark">Klik atau seret beberapa foto kamar ke area ini</div>
            <small class="text-muted fs-9">Disarankan foto ruang kamar, kamar mandi, dan detail interior</small>
          </div>
          <div id="kamarImagesPreviewWrap" class="d-none">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
              <span class="badge badge-subtle-success" id="kamarImagesCountLabel">0 foto dipilih</span>
              <div class="d-flex align-items-center gap-1.5">
                <button type="button" class="btn btn-xs btn-outline-primary" id="btnAddMoreKamarImages">
                  <i class="bi bi-plus-lg"></i> Tambah foto
                </button>
                <button type="button" class="btn btn-xs btn-light" id="btnResetKamarImages">Reset pilihan</button>
              </div>
            </div>
            <div class="jl-media-grid" id="kamarImagesGrid"></div>
          </div>
        </div>
      </div>

      @include('backend.dashboard.kosan.partials-kosan._video_input', [
        'uid'          => $isEdit ? 'kamar_edit_' . $kamar->id : 'kamar_create',
        'model'        => $isEdit ? $kamar : null,
        'contextLabel' => 'Unit Kamar',
      ])
    </x-admin.section>
  </div>

  <!-- Kolom Kanan -->
  <div class="col-12 col-lg-4">
    <div class="jl-sticky-aside">
    <x-admin.section title="Status publikasi" icon="bi-toggle-on">
      @php
        $currentAvailability = old('status_ketersediaan', $kamar->status_ketersediaan ?? 'tersedia');
      @endphp
      <x-admin.field name="status_ketersediaan" label="Status kamar" help="Jika Tidak tersedia, kamar disembunyikan dari katalog website dan tidak dapat dibooking.">
        <select name="status_ketersediaan" id="status_ketersediaan" class="form-select">
          <option value="tersedia" {{ $currentAvailability === 'tersedia' ? 'selected' : '' }}>
            Tersedia (tampil &amp; bisa dipesan)
          </option>
          <option value="tidak_tersedia" {{ $currentAvailability === 'tidak_tersedia' ? 'selected' : '' }}>
            Tidak tersedia (nonaktif / perawatan)
          </option>
        </select>
      </x-admin.field>
    </x-admin.section>

    <x-admin.section title="Harga sewa" icon="bi-cash-stack">
      <div class="jl-field">
        <label for="price_bulan" class="form-label">Harga sewa bulanan <span class="req" aria-hidden="true">*</span></label>
        <div class="input-group">
          <span class="input-group-text">Rp</span>
          <input
            type="number"
            name="price_bulan"
            id="price_bulan"
            class="form-control fw-semibold"
            value="{{ old('price_bulan', $monthly ? (int) $monthly->price : '') }}"
            placeholder="1500000"
            min="0"
            step="1"
            required
          >
        </div>
      </div>

      <div class="jl-field">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <label for="price_tahun" class="form-label mb-0">Harga sewa tahunan</label>
          <button type="button" class="btn btn-link fs-8" id="btnAutoYearly">12 &times; bulanan</button>
        </div>
        <div class="input-group">
          <span class="input-group-text">Rp</span>
          <input
            type="number"
            name="price_tahun"
            id="price_tahun"
            class="form-control"
            value="{{ old('price_tahun', $yearly ? (int) $yearly->price : '') }}"
            placeholder="Otomatis 12 × bulanan"
            min="0"
            step="1"
          >
        </div>
      </div>

      <div class="jl-field">
        <label for="cumulative_discount" class="form-label">Diskon promo (%)</label>
        @if(Auth::user()->isSuperAdmin())
          <div class="input-group">
            <input
              type="number"
              step="0.01"
              min="0"
              max="100"
              name="cumulative_discount"
              id="cumulative_discount"
              class="form-control"
              value="{{ old('cumulative_discount', $kamar->cumulative_discount ?? 0) }}"
              placeholder="0"
            >
            <span class="input-group-text">%</span>
          </div>
        @else
          <div class="input-group">
            <input type="number" id="cumulative_discount" class="form-control" value="{{ $kamar->cumulative_discount ?? 0 }}" readonly disabled>
            <span class="input-group-text">%</span>
          </div>
        @endif
      </div>

      <div class="jl-inset">
        <div class="fs-8 text-muted">Harga tampil di website</div>
        <div class="fs-5 fw-semibold text-dark tabular-nums mt-0.5" id="netPricePreviewText">
          Rp {{ number_format($netPreview, 0, ',', '.') }} <span class="fs-8 fw-normal text-muted">/ bulan</span>
        </div>
      </div>
    </x-admin.section>

    <div class="jl-section mb-0">
      <div class="jl-section-body d-grid gap-2">
        <button type="submit" class="btn btn-primary" data-loading-text="Menyimpan...">
          <i class="bi bi-check2"></i> {{ $isEdit ? 'Simpan perubahan' : 'Simpan kamar baru' }}
        </button>
        <a href="{{ $isEdit ? route('admin.kamar.show', $kamar->id) : route('admin.kamar.index') }}" class="btn btn-light">
          Batal
        </a>
      </div>
    </div>
    </div>
  </div>
</div>

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const toggleMulti = document.getElementById('toggleGenerateMultipleRooms');
      const multiWrap   = document.getElementById('multipleRoomsOptions');
      const singleWrap  = document.getElementById('wrapSingleRoomName');
      const singleInput = document.getElementById('inputSingleRoom');
      const previewGen  = document.getElementById('previewRoomGeneration');

      function syncMultiRooms() {
        if (!toggleMulti || !multiWrap) return;
        const on = toggleMulti.checked;
        multiWrap.classList.toggle('d-none', !on);
        if (singleWrap) singleWrap.classList.toggle('d-none', on);
        if (singleInput) {
          on ? singleInput.removeAttribute('required') : singleInput.setAttribute('required', 'required');
        }
        if (on && previewGen) {
          const prefix = document.getElementById('room_prefix')?.value || 'Kamar ';
          const start = parseInt(document.getElementById('room_start_number')?.value) || 101;
          const qty = Math.min(50, Math.max(1, parseInt(document.getElementById('room_quantity')?.value) || 1));
          const items = [];
          for (let i = 0; i < Math.min(4, qty); i++) items.push(prefix + (start + i));
          if (qty > 4) items.push(`… s/d ${prefix}${start + qty - 1} (${qty} unit)`);
          previewGen.textContent = items.join(', ');
        }
      }

      if (toggleMulti) {
        toggleMulti.addEventListener('change', syncMultiRooms);
        ['room_prefix', 'room_start_number', 'room_quantity'].forEach(id => {
          document.getElementById(id)?.addEventListener('input', syncMultiRooms);
        });
      }

      const priceBulan = document.getElementById('price_bulan');
      const priceTahun = document.getElementById('price_tahun');
      const discInput  = document.getElementById('cumulative_discount');
      const netText    = document.getElementById('netPricePreviewText');
      const btnYearly  = document.getElementById('btnAutoYearly');

      function updateNetPrice() {
        if (!priceBulan || !netText) return;
        const raw = parseFloat(priceBulan.value) || 0;
        const disc = parseFloat(discInput?.value) || 0;
        const net = raw > 0 ? (disc > 0 ? (disc <= 100 ? raw * (1 - disc / 100) : Math.max(0, raw - disc)) : raw) : 0;
        netText.innerHTML = 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(net)) + ' <span class="fs-8 fw-normal text-muted">/ bulan</span>';
      }

      priceBulan?.addEventListener('input', updateNetPrice);
      discInput?.addEventListener('input', updateNetPrice);
      if (btnYearly && priceBulan && priceTahun) {
        btnYearly.addEventListener('click', function () {
          const val = parseFloat(priceBulan.value) || 0;
          if (val > 0) priceTahun.value = Math.round(val * 12);
        });
      }

      const imgDropzone = document.getElementById('kamarImagesDropzone');
      const imgInput = document.getElementById('kamarImagesInput');
      const imgPlaceholder = document.getElementById('kamarImagesPlaceholder');
      const imgPreviewWrap = document.getElementById('kamarImagesPreviewWrap');
      const imgGrid = document.getElementById('kamarImagesGrid');
      const imgCount = document.getElementById('kamarImagesCountLabel');
      const btnAddMoreImg = document.getElementById('btnAddMoreKamarImages');
      const btnResetImg = document.getElementById('btnResetKamarImages');
      let selectedKamarFiles = new DataTransfer();

      function renderKamarImagePreviews() {
        const files = Array.from(selectedKamarFiles.files || []);
        if (imgGrid) imgGrid.innerHTML = '';

        if (!files.length) {
          if (imgCount) imgCount.textContent = '0 foto dipilih';
          imgPreviewWrap?.classList.add('d-none');
          imgPlaceholder?.classList.remove('d-none');
          return;
        }

        if (imgCount) imgCount.textContent = `${files.length} foto dipilih`;
        imgPlaceholder?.classList.add('d-none');
        imgPreviewWrap?.classList.remove('d-none');

        files.forEach((f, idx) => {
          const card = document.createElement('div');
          card.className = 'jl-media-card';

          const badge = document.createElement('span');
          badge.className = 'jl-media-idx';
          badge.textContent = `#${idx + 1}`;
          card.appendChild(badge);

          const removeBtn = document.createElement('button');
          removeBtn.type = 'button';
          removeBtn.className = 'position-absolute top-0 end-0 m-1 btn btn-dark btn-xs rounded-circle d-inline-flex align-items-center justify-content-center p-0';
          removeBtn.style.cssText = 'width:22px;height:22px;opacity:.82;z-index:2;line-height:1;';
          removeBtn.setAttribute('aria-label', `Hapus foto ${f.name}`);
          removeBtn.innerHTML = '&times;';
          removeBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const nextQueue = new DataTransfer();
            Array.from(selectedKamarFiles.files).forEach((item, i) => {
              if (i !== idx) nextQueue.items.add(item);
            });
            selectedKamarFiles = nextQueue;
            if (imgInput) imgInput.files = selectedKamarFiles.files;
            renderKamarImagePreviews();
          });
          card.appendChild(removeBtn);

          const reader = new FileReader();
          reader.onload = ev => {
            const imgEl = document.createElement('img');
            imgEl.src = ev.target.result;
            imgEl.alt = f.name || 'Preview';
            card.insertBefore(imgEl, badge);
          };
          reader.readAsDataURL(f);

          imgGrid?.appendChild(card);
        });
      }

      function appendKamarFiles(fileList) {
        Array.from(fileList || []).forEach(file => {
          if (!file.type || !file.type.startsWith('image/')) return;
          const alreadyExists = Array.from(selectedKamarFiles.files).some(
            existing => existing.name === file.name && existing.size === file.size && existing.lastModified === file.lastModified
          );
          if (!alreadyExists) {
            selectedKamarFiles.items.add(file);
          }
        });
        if (imgInput) imgInput.files = selectedKamarFiles.files;
        renderKamarImagePreviews();
      }

      if (imgInput) {
        imgInput.addEventListener('click', e => e.stopPropagation());
        imgInput.addEventListener('change', function () {
          if (this.files && this.files.length) appendKamarFiles(this.files);
        });
      }

      if (imgDropzone) {
        imgDropzone.addEventListener('click', e => {
          if (e.target.closest('button')) return;
          imgInput?.click();
        });
        imgDropzone.addEventListener('keydown', e => {
          if ((e.key === 'Enter' || e.key === ' ') && e.target === imgDropzone) {
            e.preventDefault();
            imgInput?.click();
          }
        });
        imgDropzone.addEventListener('dragover', e => {
          e.preventDefault();
          imgDropzone.classList.add('is-dragover');
        });
        imgDropzone.addEventListener('dragleave', () => imgDropzone.classList.remove('is-dragover'));
        imgDropzone.addEventListener('drop', e => {
          e.preventDefault();
          imgDropzone.classList.remove('is-dragover');
          if (e.dataTransfer && e.dataTransfer.files) appendKamarFiles(e.dataTransfer.files);
        });
      }

      btnAddMoreImg?.addEventListener('click', e => {
        e.preventDefault();
        e.stopPropagation();
        imgInput?.click();
      });

      btnResetImg?.addEventListener('click', e => {
        e.preventDefault();
        e.stopPropagation();
        selectedKamarFiles = new DataTransfer();
        if (imgInput) {
          imgInput.value = '';
          imgInput.files = selectedKamarFiles.files;
        }
        renderKamarImagePreviews();
      });
    });
  </script>
@endpush
