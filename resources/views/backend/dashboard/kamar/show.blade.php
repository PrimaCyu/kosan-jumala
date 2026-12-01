@extends('backend.dashboard.main')
@section('title', $kamar->room)
@section('content')

@php
  $status = $kamar->room_status;
  $monthly = $kamar->monthly_price;
  $yearly  = $kamar->yearly_price;
  $rawMonthly = $monthly ? (float) $monthly->price : 0;
  $disc = $monthly && (float) $monthly->discount > 0 ? (float) $monthly->discount : (float) ($kamar->cumulative_discount ?? 0);
  $netMonthly = ($rawMonthly > 0 && $disc > 0)
      ? ($disc <= 100 ? $rawMonthly * (1 - $disc / 100) : max(0, $rawMonthly - $disc))
      : $rawMonthly;
  $fasilitasArr = array_values(array_filter(array_map('trim', explode(',', (string) $kamar->fasilitas))));
  $activeTenant = $kamar->active_tenant;
@endphp

<x-admin.page-header :title="$kamar->room" description="Detail unit kamar, tarif sewa, galeri foto, dan riwayat penyewa.">
  <x-slot:actions>
    <a href="{{ route('admin.kamar.index') }}" class="btn btn-light">
      <i class="bi bi-arrow-left"></i> Daftar kamar
    </a>
    @if($kamar->isBookable())
      <a href="{{ route('kamar.detail', $kamar->id) }}" target="_blank" rel="noopener" class="btn btn-light">
        <i class="bi bi-box-arrow-up-right"></i> Website
      </a>
    @endif
    <form action="{{ route('admin.kamar.toggle-status', $kamar->id) }}" method="POST" class="d-inline m-0">
      @csrf
      @method('PATCH')
      <button type="submit" class="btn btn-light">
        <i class="bi {{ $kamar->isBookable() ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
        {{ $kamar->isBookable() ? 'Nonaktifkan' : 'Aktifkan' }}
      </button>
    </form>
    <a href="{{ route('admin.kamar.edit', $kamar->id) }}" class="btn btn-primary">
      <i class="bi bi-pencil"></i> Edit kamar
    </a>
    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteDetailKamar" aria-label="Hapus kamar">
      <i class="bi bi-trash3"></i>
    </button>
  </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
  <div class="container-fluid">
    @include('backend.dashboard.kosan.kamar.partials.alerts')

    <div class="d-flex align-items-center flex-wrap gap-2 mb-4">
      <x-admin.status-badge :status="$status" />
      @if($kamar->tipe_kamar)<span class="badge badge-subtle-gold">{{ $kamar->tipe_kamar }}</span>@endif
      @if($kamar->luas_kamar)<span class="badge badge-subtle-secondary">{{ $kamar->luas_kamar }}</span>@endif
      @if($kamar->lantai)<span class="badge badge-subtle-secondary">{{ $kamar->lantai }}</span>@endif
      <span class="badge badge-subtle-secondary tabular-nums">{{ number_format($kamar->views ?? 0) }}x dilihat</span>
    </div>

    <div class="row g-4">
      <!-- Kolom Kiri -->
      <div class="col-12 col-lg-8">
        <x-admin.section :title="'Galeri foto (' . $kamar->productKamarImageKosan->count() . ')'" icon="bi-images">
          <x-slot:actions>
            <form action="{{ route('admin.kamar.image.store', $kamar->id) }}" method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-2 m-0" data-submit-loading="Mengunggah...">
              @csrf
              <input type="file" name="images[]" accept="image/*" multiple class="form-control form-control-sm" style="max-width: 13rem;" aria-label="Pilih foto kamar" required>
              <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-upload"></i> Upload
              </button>
            </form>
          </x-slot:actions>

          @if($kamar->productKamarImageKosan->count() > 0)
            <div class="row g-3">
              @foreach($kamar->productKamarImageKosan as $img)
                <div class="col-6 col-sm-4 col-md-3">
                  <div class="border rounded overflow-hidden bg-light">
                    <img src="{{ asset('storage/' . $img->image) }}" alt="{{ $kamar->room }}" loading="lazy" class="w-100 object-fit-cover" style="height: 120px;">
                    <form action="{{ route('admin.kamar.image.destroy', [$kamar->id, $img->id]) }}" method="POST" class="p-1.5 border-top bg-white m-0">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-xs btn-outline-danger w-100" onclick="return confirm('Hapus foto kamar ini?')">
                        <i class="bi bi-trash3"></i> Hapus
                      </button>
                    </form>
                  </div>
                </div>
              @endforeach
            </div>
          @else
            <x-admin.empty-state icon="bi-image" title="Belum ada foto kamar" description="Unggah foto interior kamar agar tampil di halaman publik." />
          @endif
        </x-admin.section>

        <x-admin.section title="Spesifikasi &amp; fasilitas" icon="bi-list-check">
          <dl class="jl-dl pb-3 mb-4 border-bottom">
            <div>
              <dt>Nama / nomor</dt>
              <dd>{{ $kamar->room }}</dd>
            </div>
            <div>
              <dt>Tipe kamar</dt>
              <dd>{{ $kamar->tipe_kamar ?: 'Standard' }}</dd>
            </div>
            <div>
              <dt>Luas kamar</dt>
              <dd>{{ $kamar->luas_kamar ?: '—' }}</dd>
            </div>
            <div>
              <dt>Lantai</dt>
              <dd>{{ $kamar->lantai ?: '—' }}</dd>
            </div>
          </dl>

          <div class="mb-4">
            <div class="fs-8 fw-semibold text-muted mb-2">Fasilitas kamar</div>
            @if(!empty($fasilitasArr))
              <div class="d-flex flex-wrap gap-1.5">
                @foreach($fasilitasArr as $fas)
                  <span class="badge badge-subtle-secondary">{{ $fas }}</span>
                @endforeach
              </div>
            @else
              <span class="text-muted fs-8">Belum ada fasilitas dipilih.</span>
            @endif
          </div>

          <div>
            <div class="fs-8 fw-semibold text-muted mb-2">Deskripsi</div>
            <div class="jl-inset fs-8 text-body">
              @if(!empty(trim(strip_tags($kamar->description ?? ''))))
                {!! \App\Support\HtmlSanitizer::clean($kamar->description) !!}
              @else
                <span class="text-muted">Deskripsi kamar belum ditambahkan.</span>
              @endif
            </div>
          </div>

          @if(!empty($kamar->catatan))
            <div class="mt-3 pt-3 border-top">
              <div class="fs-8 fw-semibold text-muted mb-1">Catatan tambahan</div>
              <div class="fs-8 text-dark">{{ $kamar->catatan }}</div>
            </div>
          @endif
        </x-admin.section>

        <x-admin.section :title="'Riwayat penyewa & booking (' . $kamar->tamu->count() . ')'" icon="bi-people" :flush="true" class="mb-lg-0">
          <div class="jl-table-wrap">
            <table class="table table-hover jl-table-min-md">
              <thead>
                <tr>
                  <th>Penyewa</th>
                  <th>Periode sewa</th>
                  <th>Total bayar</th>
                  <th>Status</th>
                  <th class="text-end"><span class="visually-hidden">Aksi</span></th>
                </tr>
              </thead>
              <tbody>
                @forelse($kamar->tamu as $tamu)
                  <tr>
                    <td>
                      <div class="jl-cell-title">{{ $tamu->name }}</div>
                      <div class="jl-cell-sub">{{ $tamu->telp }} · {{ $tamu->email }}</div>
                    </td>
                    <td class="jl-num text-nowrap">
                      {{ \Carbon\Carbon::parse($tamu->start_date)->format('d M Y') }} – {{ \Carbon\Carbon::parse($tamu->end_date)->format('d M Y') }}
                    </td>
                    <td class="jl-num fw-semibold text-dark text-nowrap">
                      Rp {{ number_format((float) $tamu->total_price, 0, ',', '.') }}
                    </td>
                    <td>
                      @if($tamu->status === 'approved' && $tamu->checked_out_at)
                        <span class="badge badge-subtle-secondary">Selesai (Check-Out)</span>
                      @else
                        <x-admin.status-badge type="booking" :status="$tamu->status" />
                      @endif
                    </td>
                    <td class="text-end">
                      <form action="{{ route('admin.kamar.tamu.destroy', [$kamar->id, $tamu->id]) }}" method="POST" class="d-inline m-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="jl-link-action is-danger" onclick="return confirm('Arsipkan catatan penyewa ini?')" aria-label="Arsipkan penyewa">
                          <i class="bi bi-trash3"></i> Arsipkan
                        </button>
                      </form>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5">
                      <x-admin.empty-state icon="bi-people" title="Belum ada riwayat" description="Belum ada riwayat pemesanan untuk unit kamar ini." />
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </x-admin.section>
      </div>

      <!-- Kolom Kanan -->
      <div class="col-12 col-lg-4">
        <x-admin.section title="Tarif sewa" icon="bi-cash-stack">
          <div class="jl-inset mb-3">
            <div class="fs-8 text-muted">Tarif bulanan</div>
            @if($rawMonthly > 0)
              @if($disc > 0)
                <div class="fs-8 text-muted mt-1"><s>Rp {{ number_format($rawMonthly, 0, ',', '.') }}</s></div>
              @endif
              <div class="fs-4 fw-semibold text-dark tabular-nums">
                Rp {{ number_format($netMonthly, 0, ',', '.') }} <span class="fs-8 fw-normal text-muted">/ bulan</span>
              </div>
              @if($disc > 0)
                <span class="badge badge-subtle-success mt-1">Diskon {{ round($disc) }}%</span>
              @endif
            @else
              <div class="fs-8 text-muted mt-1">Tarif bulanan belum diatur.</div>
            @endif
          </div>

          <div class="jl-inset">
            <div class="fs-8 text-muted">Tarif tahunan</div>
            @if($yearly)
              @php
                $rawYearly = (float) $yearly->price;
                $yDisc = (float) ($yearly->discount ?? 0);
                $netYearly = ($rawYearly > 0 && $yDisc > 0)
                    ? ($yDisc <= 100 ? max(0, $rawYearly * (1 - $yDisc / 100)) : max(0, $rawYearly - $yDisc))
                    : $rawYearly;
              @endphp
              @if($yDisc > 0 && $rawYearly > 0)
                <div class="fs-8 text-muted mt-1"><s>Rp {{ number_format($rawYearly, 0, ',', '.') }}</s></div>
              @endif
              <div class="fs-5 fw-semibold text-dark tabular-nums mt-0.5">
                Rp {{ number_format($netYearly, 0, ',', '.') }} <span class="fs-8 fw-normal text-muted">/ tahun</span>
              </div>
              @if($yDisc > 0)
                <span class="badge badge-subtle-success mt-1">Diskon {{ round($yDisc) }}%</span>
              @endif
            @else
              <div class="fs-8 text-muted mt-1">Belum diatur.</div>
            @endif
          </div>
        </x-admin.section>

        <x-admin.section title="Penghuni aktif" icon="bi-person-badge">
          <x-slot:actions>
            <button type="button" class="btn btn-light btn-xs" data-bs-toggle="modal" data-bs-target="#modalManualTamu">
              <i class="bi bi-person-plus"></i> Catat manual
            </button>
          </x-slot:actions>

          @if($activeTenant)
            <div class="fw-semibold text-dark fs-6">{{ $activeTenant->name }}</div>
            <div class="fs-8 text-muted mb-3">{{ $activeTenant->email }}</div>
            <dl class="jl-dl jl-inset mb-3">
              <div>
                <dt>Periode</dt>
                <dd class="jl-num fs-8">{{ \Carbon\Carbon::parse($activeTenant->start_date)->format('d M Y') }} – {{ \Carbon\Carbon::parse($activeTenant->end_date)->format('d M Y') }}</dd>
              </div>
              <div>
                <dt>Metode</dt>
                <dd class="fs-8">{{ $activeTenant->payment_method_label }}</dd>
              </div>
            </dl>
            <div class="d-grid gap-2">
              @if($activeTenant->telp)
                <a href="https://wa.me/{{ $activeTenant->whatsapp_number }}" target="_blank" rel="noopener" class="btn btn-light btn-sm">
                  <i class="bi bi-whatsapp text-success"></i> Hubungi WhatsApp
                </a>
              @endif
              <form action="{{ route('admin.kamar.tamu.renew', [$kamar->id, $activeTenant->id]) }}" method="POST" class="d-flex gap-1.5 m-0" data-submit-loading="Memperpanjang...">
                @csrf
                @method('PUT')
                <input type="number" name="bulan" value="1" min="1" max="12" class="form-control form-control-sm" style="max-width: 72px;" aria-label="Jumlah bulan perpanjangan" title="Jumlah bulan perpanjangan">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Perpanjang (+bln)</button>
              </form>
              <button type="button" class="btn btn-light btn-sm text-warning" data-bs-toggle="modal" data-bs-target="#modalCheckoutTamu">
                <i class="bi bi-box-arrow-right"></i> Selesaikan sewa (Checkout)
              </button>
            </div>
          @else
            <p class="text-muted fs-8 mb-3">Belum ada penyewa aktif yang menempati kamar ini.</p>
            <div class="d-grid">
              <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalManualTamu">
                <i class="bi bi-person-plus"></i> Catat penghuni manual
              </button>
            </div>
          @endif
        </x-admin.section>

        @if($kamar->has_video && $kamar->video_embed)
          <x-admin.section title="Video tour" icon="bi-play-circle">
            @if($kamar->video_embed['type'] === 'file')
              <video controls class="w-100 rounded bg-dark" style="max-height: 220px;">
                <source src="{{ $kamar->video_embed['src'] }}" type="{{ $kamar->video_embed['mime'] ?? 'video/mp4' }}">
              </video>
            @else
              <a href="{{ $kamar->video_embed['original_url'] }}" target="_blank" rel="noopener" class="btn btn-light btn-sm w-100">
                <i class="bi bi-play-circle"></i> Buka video ({{ $kamar->video_embed['label'] }})
              </a>
            @endif
          </x-admin.section>
        @endif
      </div>
    </div>
  </div>
</div>

<!-- Modal Hapus Kamar -->
<div class="modal fade" id="modalDeleteDetailKamar" tabindex="-1" aria-labelledby="modalDeleteDetailKamarTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="modalDeleteDetailKamarTitle">Hapus {{ $kamar->room }}?</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted mb-0">
          @if($activeTenant)
            Kamar sedang ditempati oleh <strong class="text-dark">{{ $activeTenant->name }}</strong> sehingga tidak dapat dihapus.
          @else
            Unit kamar akan dihapus dari katalog aktif. Riwayat transaksi tetap tersimpan.
          @endif
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        @if(!$activeTenant)
          <form action="{{ route('admin.kamar.destroy', $kamar->id) }}" method="POST" class="m-0" data-submit-loading="Menghapus...">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Hapus</button>
          </form>
        @endif
      </div>
    </div>
  </div>
</div>

@if($activeTenant)
  <!-- Modal Selesaikan Sewa -->
  <div class="modal fade" id="modalCheckoutTamu" tabindex="-1" aria-labelledby="modalCheckoutTamuTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="modalCheckoutTamuTitle">Selesaikan sewa?</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <p class="text-muted mb-0">
            Status kamar <strong class="text-dark">{{ $kamar->room }}</strong> ({{ $activeTenant->name }}) akan kembali <strong class="text-dark">Tersedia</strong> tanpa menghapus histori pembayaran.
          </p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <form action="{{ route('admin.kamar.tamu.checkout', [$kamar->id, $activeTenant->id]) }}" method="POST" class="m-0" data-submit-loading="Memproses...">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn btn-primary">Ya, checkout</button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endif

<!-- Modal Catat Penghuni Manual -->
@php
  $manualPaymentMethods = \App\Models\PaymentMethod::active()->ordered()->get();
@endphp
<div class="modal fade" id="modalManualTamu" tabindex="-1" aria-labelledby="modalManualTamuTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form action="{{ route('admin.kamar.tamu.manual', $kamar->id) }}" method="POST" enctype="multipart/form-data" data-submit-loading="Menyimpan...">
        @csrf
        <div class="modal-header">
          <h2 class="modal-title" id="modalManualTamuTitle">Catat penghuni manual</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="jl-form-grid">
            <div class="jl-field">
              <label for="manual_name" class="form-label">Nama lengkap penghuni <span class="req" aria-hidden="true">*</span></label>
              <input type="text" name="name" id="manual_name" class="form-control" placeholder="Contoh: Rania Putri" required>
            </div>
            <div class="jl-field span-6">
              <label for="manual_telp" class="form-label">No. WhatsApp / HP <span class="req" aria-hidden="true">*</span></label>
              <input type="text" name="telp" id="manual_telp" class="form-control" placeholder="081234567890" required>
            </div>
            <div class="jl-field span-6">
              <label for="manual_email" class="form-label">Email <span class="req" aria-hidden="true">*</span></label>
              <input type="email" name="email" id="manual_email" class="form-control" placeholder="rania@example.com" required>
            </div>
            <div class="jl-field span-6">
              <label for="manual_start_date" class="form-label">Tanggal masuk <span class="req" aria-hidden="true">*</span></label>
              <input type="date" name="start_date" id="manual_start_date" class="form-control" value="{{ now()->toDateString() }}" required>
            </div>
            <div class="jl-field span-3">
              <label for="manual_bulan" class="form-label">Bulan</label>
              <input type="number" name="bulan" id="manual_bulan" class="form-control" value="1" min="0" max="60">
            </div>
            <div class="jl-field span-3">
              <label for="manual_tahun" class="form-label">Tahun</label>
              <input type="number" name="tahun" id="manual_tahun" class="form-control" value="0" min="0" max="10">
            </div>
            <div class="jl-field span-6">
              <label for="manual_payment_method" class="form-label">Metode pembayaran</label>
              <select name="payment_method" id="manual_payment_method" class="form-select">
                @forelse($manualPaymentMethods as $pm)
                  <option value="{{ $pm->code }}" {{ $pm->type === 'cash' ? 'selected' : '' }}>{{ $pm->name }}</option>
                @empty
                  <option value="cash" selected>Tunai / COD</option>
                  <option value="transfer">Transfer Bank</option>
                @endforelse
              </select>
            </div>
            <div class="jl-field span-6">
              <label for="manual_custom_price" class="form-label">Nominal khusus <span class="text-muted fw-normal">(opsional)</span></label>
              <input type="number" name="custom_total_price" id="manual_custom_price" class="form-control" min="0" placeholder="Kosongkan = hitung otomatis">
            </div>
            <div class="jl-field">
              <label for="manual_proof" class="form-label">Bukti pembayaran <span class="text-muted fw-normal">(opsional)</span></label>
              <input type="file" name="proof_of_transfer" id="manual_proof" class="form-control" accept="image/jpeg,image/png,image/webp">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan &amp; aktifkan</button>
        </div>
      </form>
    </div>
  </div>
</div>

@endsection
