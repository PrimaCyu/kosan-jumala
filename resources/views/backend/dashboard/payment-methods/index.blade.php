@extends('backend.dashboard.main')
@section('title', 'Metode Pembayaran')
@section('content')

@php
  $currentKosan = $kosan ?? \App\Models\ProductKosan::jumala();
  $currentPpnVal = rtrim(rtrim(number_format($currentKosan->effective_ppn, 2, '.', ''), '0'), '.');
  if ($currentPpnVal === '') { $currentPpnVal = '0'; }
@endphp

<x-admin.page-header title="Metode Pembayaran" description="Kelola opsi pembayaran dan tarif pajak untuk transaksi sewa kamar.">
  <x-slot:actions>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahMetode">
      <i class="bi bi-plus-lg"></i> Tambah metode
    </button>
  </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
  <div class="container-fluid">
    @include('backend.dashboard.kosan.kamar.partials.alerts')

    <x-admin.section title="Pajak sewa (PPN)" icon="bi-percent" description="Diterapkan otomatis pada kalkulasi booking. Isi 0 untuk harga all-in.">
      <form action="{{ route('admin.payment-methods.tax') }}" method="POST" class="row g-3 align-items-end m-0">
        @csrf
        @method('PATCH')
        <div class="col-12 col-sm-6 col-md-4">
          <label for="tax-ppn-input" class="form-label">Tarif PPN (%)</label>
          <div class="input-group">
            <input type="number" name="ppn_percentage" id="tax-ppn-input" class="form-control" min="0" max="100" step="0.01" value="{{ old('ppn_percentage', $currentPpnVal) }}" required>
            <span class="input-group-text">%</span>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-md-8 d-flex flex-wrap gap-2 justify-content-md-end">
          <button type="button" class="btn btn-light" onclick="document.getElementById('tax-ppn-input').value='0'">
            Set 0% (All-in)
          </button>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-check2"></i> Simpan pajak
          </button>
        </div>
      </form>
    </x-admin.section>

    <section class="jl-section">
      <div class="jl-toolbar">
        <div class="jl-toolbar-start">
          <h2 class="jl-section-title">Daftar metode ({{ $paymentMethods->total() }})</h2>
        </div>
        <div class="jl-toolbar-end">
          <form action="{{ route('admin.payment-methods.index') }}" method="GET" class="d-flex align-items-center gap-2 m-0" role="search">
            <div class="jl-search">
              <i class="bi bi-search"></i>
              <input type="search" name="search" class="form-control" placeholder="Cari nama atau rekening…" value="{{ request('search') }}" autocomplete="off" aria-label="Cari metode pembayaran">
            </div>
            @if(request('search'))
              <a href="{{ route('admin.payment-methods.index') }}" class="btn btn-light">Reset</a>
            @endif
          </form>
        </div>
      </div>

      <div class="jl-table-wrap">
        <table class="table table-hover jl-table-min-md">
          <thead>
            <tr>
              <th>Metode pembayaran</th>
              <th>Rekening / tujuan</th>
              <th>QRIS</th>
              <th>Status</th>
              <th class="text-end"><span class="visually-hidden">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @forelse($paymentMethods as $item)
              <tr>
                <td>
                  <div class="jl-cell-title">{{ $item->name }}</div>
                  <div class="jl-cell-sub">
                    {{ $item->type_label }}@if($item->bank_code) · {{ $item->bank_code }}@endif
                  </div>
                </td>
                <td>
                  @if($item->account_number)
                    <span class="jl-cell-title jl-num">{{ $item->account_number }}</span>
                  @elseif($item->type === 'qris')
                    <span class="fs-8">Scan Barcode QRIS</span>
                  @elseif($item->type === 'cash')
                    <span class="fs-8">Tunai di Tempat</span>
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
                <td>
                  @if($item->qr_image_url)
                    <button type="button" class="btn btn-light btn-xs p-1" data-bs-toggle="modal" data-bs-target="#modalViewQr{{ $item->id }}" aria-label="Lihat gambar QR {{ $item->name }}">
                      <img src="{{ $item->qr_image_url }}" alt="QR" style="width: 22px; height: 22px; object-fit: contain;">
                    </button>
                  @elseif($item->type === 'qris')
                    <span class="badge badge-subtle-warning">Belum upload QR</span>
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
                <td>
                  <form action="{{ route('admin.payment-methods.toggle', $item->id) }}" method="POST" class="d-inline m-0">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="badge {{ $item->is_active ? 'badge-subtle-success' : 'badge-subtle-secondary' }} border-0 cursor-pointer" title="Klik untuk mengubah status">
                      <span class="jl-status-dot" aria-hidden="true"></span>
                      {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                    </button>
                  </form>
                </td>
                <td class="text-end text-nowrap">
                  <div class="jl-row-actions">
                    <button type="button" class="jl-link-action" data-bs-toggle="modal" data-bs-target="#modalEditMetode{{ $item->id }}">
                      <i class="bi bi-pencil-square"></i> Edit
                    </button>
                    <button type="button" class="jl-link-action is-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteMetode{{ $item->id }}" aria-label="Hapus metode {{ $item->name }}">
                      <i class="bi bi-trash3"></i> Hapus
                    </button>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5">
                  <x-admin.empty-state icon="bi-credit-card" title="Belum ada metode pembayaran" description="Tambahkan metode pembayaran baru untuk mempermudah transaksi penyewa." />
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($paymentMethods->hasPages())
        <div class="jl-pagination">
          <span>Menampilkan {{ $paymentMethods->firstItem() }}–{{ $paymentMethods->lastItem() }} dari {{ $paymentMethods->total() }} metode</span>
          {{ $paymentMethods->links('pagination::bootstrap-5') }}
        </div>
      @endif
    </section>
  </div>
</div>

<!-- Modal Tambah Metode -->
<div class="modal fade" id="modalTambahMetode" tabindex="-1" aria-labelledby="modalTambahMetodeTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form action="{{ route('admin.payment-methods.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="modal-header">
          <h2 class="modal-title" id="modalTambahMetodeTitle">Tambah metode pembayaran</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="jl-form-grid">
            <div class="jl-field span-6">
              <label for="create-type-select" class="form-label">Kategori metode <span class="req" aria-hidden="true">*</span></label>
              <select name="type" id="create-type-select" class="form-select" required onchange="handleTypeChange('create')">
                <option value="bank" selected>Transfer Bank (BCA, Mandiri, BRI, dll)</option>
                <option value="qris">QRIS (Scan Barcode)</option>
                <option value="ewallet">E-Wallet (DANA, GoPay, OVO, ShopeePay)</option>
                <option value="cash">Tunai / COD (Bayar di Lokasi)</option>
              </select>
            </div>
            <div class="jl-field span-6">
              <label for="create_name" class="form-label">Nama layanan / bank <span class="req" aria-hidden="true">*</span></label>
              <input type="text" name="name" id="create_name" class="form-control" placeholder="Contoh: Bank BRI / DANA / QRIS" required>
            </div>
            <div class="jl-field span-4" id="create-field-code">
              <label for="create_bank_code" class="form-label">Kode singkat</label>
              <input type="text" name="bank_code" id="create_bank_code" class="form-control text-uppercase" placeholder="Contoh: BRI, DANA" maxlength="10">
            </div>
            <div class="jl-field span-4" id="create-field-rek">
              <label for="create_account_number" class="form-label">No. rekening / akun</label>
              <input type="text" name="account_number" id="create_account_number" class="form-control tabular-nums" placeholder="Contoh: 0123456789">
            </div>
            <div class="jl-field span-4" id="create-field-holder">
              <label for="create_account_holder" class="form-label">Atas nama</label>
              <input type="text" name="account_holder" id="create_account_holder" class="form-control" placeholder="Contoh: Jumala Living">
            </div>
            <div class="jl-field" id="create-field-qr">
              <label for="create_qr_image" class="form-label">Gambar QRIS / barcode (opsional)</label>
              <input type="file" name="qr_image" id="create_qr_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/jpg" onchange="previewQrUpload(event, 'create-preview-box')">
              <div class="form-text">Gambar rasio 1:1 (persegi), maks 2 MB.</div>
              <div id="create-preview-box" class="mt-2 text-center d-none p-2 bg-light border rounded">
                <img src="" alt="Pratinjau QR" class="img-thumbnail rounded p-1 bg-white" style="max-height: 140px; aspect-ratio: 1/1; object-fit: contain;">
              </div>
            </div>
            <div class="jl-field">
              <label for="create_instructions" class="form-label">Instruksi pembayaran (opsional)</label>
              <textarea name="instructions" id="create_instructions" class="form-control" rows="2" placeholder="Catatan atau panduan bagi calon penyewa..."></textarea>
            </div>
            <div class="jl-field span-6">
              <label for="create_sort_order" class="form-label">Urutan tampil</label>
              <input type="number" name="sort_order" id="create_sort_order" class="form-control" value="0" min="0">
            </div>
            <div class="jl-field span-6 d-flex align-items-end">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="create-status-active" checked>
                <label class="form-check-label fs-8 text-dark cursor-pointer" for="create-status-active">Aktifkan metode ini</label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan metode</button>
        </div>
      </form>
    </div>
  </div>
</div>

@foreach($paymentMethods as $item)
  <div class="modal fade" id="modalEditMetode{{ $item->id }}" tabindex="-1" aria-labelledby="modalEditMetodeTitle{{ $item->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <form action="{{ route('admin.payment-methods.update', $item->id) }}" method="POST" enctype="multipart/form-data">
          @csrf
          @method('PUT')
          <div class="modal-header">
            <h2 class="modal-title" id="modalEditMetodeTitle{{ $item->id }}">Edit: {{ $item->name }}</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="jl-form-grid">
              <div class="jl-field span-6">
                <label for="edit{{ $item->id }}-type-select" class="form-label">Kategori metode <span class="req" aria-hidden="true">*</span></label>
                <select name="type" class="form-select edit-type-select" data-prefix="edit{{ $item->id }}" required onchange="handleTypeChange('edit{{ $item->id }}')" id="edit{{ $item->id }}-type-select">
                  <option value="bank" {{ $item->type === 'bank' ? 'selected' : '' }}>Transfer Bank</option>
                  <option value="qris" {{ $item->type === 'qris' ? 'selected' : '' }}>QRIS</option>
                  <option value="ewallet" {{ $item->type === 'ewallet' ? 'selected' : '' }}>E-Wallet</option>
                  <option value="cash" {{ $item->type === 'cash' ? 'selected' : '' }}>Tunai / COD</option>
                </select>
              </div>
              <div class="jl-field span-6">
                <label for="edit_name_{{ $item->id }}" class="form-label">Nama layanan / bank <span class="req" aria-hidden="true">*</span></label>
                <input type="text" name="name" id="edit_name_{{ $item->id }}" class="form-control" value="{{ $item->name }}" required>
              </div>
              <div class="jl-field span-4">
                <label for="edit_bank_code_{{ $item->id }}" class="form-label">Kode singkat</label>
                <input type="text" name="bank_code" id="edit_bank_code_{{ $item->id }}" class="form-control text-uppercase" value="{{ $item->bank_code }}" maxlength="10">
              </div>
              <div class="jl-field span-4" id="edit{{ $item->id }}-field-rek">
                <label for="edit_account_number_{{ $item->id }}" class="form-label">No. rekening / akun</label>
                <input type="text" name="account_number" id="edit_account_number_{{ $item->id }}" class="form-control tabular-nums" value="{{ $item->account_number }}" placeholder="Contoh: 1234567890">
              </div>
              <div class="jl-field span-4" id="edit{{ $item->id }}-field-holder">
                <label for="edit_account_holder_{{ $item->id }}" class="form-label">Atas nama</label>
                <input type="text" name="account_holder" id="edit_account_holder_{{ $item->id }}" class="form-control" value="{{ $item->account_holder }}" placeholder="Contoh: Jumala Living">
              </div>
              <input type="hidden" name="code" value="{{ $item->code }}">
              <div class="jl-field" id="edit{{ $item->id }}-field-qr">
                <label for="edit_qr_image_{{ $item->id }}" class="form-label">Gambar QRIS / barcode</label>
                @if($item->qr_image_url)
                  <div class="d-flex align-items-center gap-3 mb-2 p-2 bg-light rounded border">
                    <img src="{{ $item->qr_image_url }}" alt="QR" class="rounded border bg-white p-1" style="width: 44px; height: 44px; object-fit: contain;">
                    <div class="flex-grow-1">
                      <span class="fs-8 text-dark fw-semibold d-block">QR terpasang</span>
                      <div class="form-check mt-0.5">
                        <input class="form-check-input" type="checkbox" name="delete_qr_image" value="1" id="delQr{{ $item->id }}">
                        <label class="form-check-label fs-9 text-danger cursor-pointer" for="delQr{{ $item->id }}">Hapus QR ini</label>
                      </div>
                    </div>
                  </div>
                @endif
                <input type="file" name="qr_image" id="edit_qr_image_{{ $item->id }}" class="form-control" accept="image/jpeg,image/png,image/webp,image/jpg" onchange="previewQrUpload(event, 'edit{{ $item->id }}-preview-box')">
                <div class="form-text">Unggah file baru jika ingin mengganti QR (maks 2 MB).</div>
                <div id="edit{{ $item->id }}-preview-box" class="mt-2 text-center d-none p-2 bg-light border rounded">
                  <img src="" alt="Pratinjau QR" class="img-thumbnail rounded p-1 bg-white" style="max-height: 140px; aspect-ratio: 1/1; object-fit: contain;">
                </div>
              </div>
              <div class="jl-field">
                <label for="edit_instructions_{{ $item->id }}" class="form-label">Instruksi pembayaran</label>
                <textarea name="instructions" id="edit_instructions_{{ $item->id }}" class="form-control" rows="2">{{ $item->instructions }}</textarea>
              </div>
              <div class="jl-field span-6">
                <label for="edit_sort_order_{{ $item->id }}" class="form-label">Urutan tampil</label>
                <input type="number" name="sort_order" id="edit_sort_order_{{ $item->id }}" class="form-control" value="{{ $item->sort_order }}" min="0">
              </div>
              <div class="jl-field span-6 d-flex align-items-end">
                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" name="is_active" value="1" id="edit-active-{{ $item->id }}" {{ $item->is_active ? 'checked' : '' }}>
                  <label class="form-check-label fs-8 text-dark cursor-pointer" for="edit-active-{{ $item->id }}">Status aktif</label>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan perubahan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  @if($item->qr_image_url)
    <div class="modal fade" id="modalViewQr{{ $item->id }}" tabindex="-1" aria-labelledby="modalViewQrTitle{{ $item->id }}" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content text-center">
          <div class="modal-header">
            <h2 class="modal-title" id="modalViewQrTitle{{ $item->id }}">{{ $item->name }}</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="p-2 bg-white border rounded mb-2 d-inline-block">
              <img src="{{ $item->qr_image_url }}" alt="QRIS {{ $item->name }}" class="img-fluid rounded" style="max-height: 200px; aspect-ratio: 1/1; object-fit: contain;">
            </div>
            @if($item->account_holder)
              <div class="fs-8 text-muted">a/n <strong class="text-dark">{{ $item->account_holder }}</strong></div>
            @endif
          </div>
          <div class="modal-footer justify-content-between">
            <a href="{{ $item->qr_image_url }}" download="QRIS-{{ $item->code }}.png" class="btn btn-light btn-sm">
              <i class="bi bi-download"></i> Unduh
            </a>
            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
          </div>
        </div>
      </div>
    </div>
  @endif

  <div class="modal fade" id="modalDeleteMetode{{ $item->id }}" tabindex="-1" aria-labelledby="modalDeleteMetodeTitle{{ $item->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="modalDeleteMetodeTitle{{ $item->id }}">Hapus metode?</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <p class="text-muted mb-0">Hapus <strong class="text-dark">{{ $item->name }}</strong> dari opsi pembayaran?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <form action="{{ route('admin.payment-methods.destroy', $item->id) }}" method="POST" class="m-0">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Hapus</button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endforeach

@push('scripts')
<script>
  function handleTypeChange(prefix) {
    const typeSelect = document.getElementById(prefix + '-type-select');
    if (!typeSelect) return;
    const val = typeSelect.value;
    const fieldRek = document.getElementById(prefix + '-field-rek');
    const fieldHolder = document.getElementById(prefix + '-field-holder');
    const fieldQr = document.getElementById(prefix + '-field-qr');

    if (val === 'cash') {
      fieldRek?.classList.add('d-none');
      fieldHolder?.classList.add('d-none');
      fieldQr?.classList.add('d-none');
    } else if (val === 'qris') {
      fieldRek?.classList.add('d-none');
      fieldHolder?.classList.remove('d-none');
      fieldQr?.classList.remove('d-none');
    } else {
      fieldRek?.classList.remove('d-none');
      fieldHolder?.classList.remove('d-none');
      fieldQr?.classList.remove('d-none');
    }
  }

  function previewQrUpload(event, previewBoxId) {
    const file = event.target.files[0];
    const previewBox = document.getElementById(previewBoxId);
    if (!previewBox) return;

    if (file) {
      if (file.size > 2 * 1024 * 1024) {
        alert('Ukuran file maksimal 2 MB!');
        event.target.value = '';
        previewBox.classList.add('d-none');
        return;
      }
      const reader = new FileReader();
      reader.onload = function(e) {
        const img = previewBox.querySelector('img');
        if (img) img.src = e.target.result;
        previewBox.classList.remove('d-none');
      };
      reader.readAsDataURL(file);
    } else {
      previewBox.classList.add('d-none');
    }
  }

  document.addEventListener('DOMContentLoaded', function() {
    handleTypeChange('create');
    document.querySelectorAll('.edit-type-select').forEach(selectEl => {
      const prefix = selectEl.getAttribute('data-prefix');
      if (prefix) handleTypeChange(prefix);
    });
  });
</script>
@endpush

@endsection
