@extends('backend.dashboard.main')
@section('title', 'Permintaan Booking')
@section('content')

@php
  $statusFilter = $statusFilter ?? 'pending';
  $keep = request()->except(['status', 'page']);
  $tabs = [
    ['label' => 'Menunggu review', 'count' => $countPending ?? 0,  'active' => $statusFilter === 'pending',  'href' => route('admin.booking.index', $keep + ['status' => 'pending'])],
    ['label' => 'Disetujui',       'count' => $countApproved ?? 0, 'active' => $statusFilter === 'approved', 'href' => route('admin.booking.index', $keep + ['status' => 'approved'])],
    ['label' => 'Ditolak',         'count' => $countReject ?? 0,   'active' => $statusFilter === 'reject',   'href' => route('admin.booking.index', $keep + ['status' => 'reject'])],
    ['label' => 'Semua',           'count' => $countAll ?? 0,      'active' => $statusFilter === 'all',      'href' => route('admin.booking.index', $keep + ['status' => 'all'])],
  ];
  $isFiltered = request()->filled('status') || request()->filled('search');
@endphp

<x-admin.page-header title="Permintaan Booking" description="Verifikasi pemesanan unit kamar, bukti transfer, dan rekam jejak transaksi.">
  <x-slot:actions>
    @if(($countPending ?? 0) > 0)
      <span class="badge badge-subtle-warning py-1.5 px-2.5">{{ $countPending }} menunggu review</span>
    @endif
  </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
  <div class="container-fluid">
    @include('backend.dashboard.kosan.kamar.partials.alerts')

    <x-admin.tabs :items="$tabs" :floating="true" />

    <section class="jl-section">
      <div class="jl-toolbar">
        <div class="jl-toolbar-start">
          <h2 class="jl-section-title">Daftar transaksi ({{ $bookings->total() }})</h2>
        </div>
        <div class="jl-toolbar-end">
          <form action="{{ route('admin.booking.index') }}" method="GET" class="d-flex align-items-center gap-2 m-0" role="search">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <div class="jl-search">
              <i class="bi bi-search"></i>
              <input type="search" name="search" class="form-control" placeholder="Cari nama, telp, kamar…" value="{{ request('search') }}" autocomplete="off" aria-label="Cari transaksi booking">
            </div>
            @if($isFiltered)
              <a href="{{ route('admin.booking.index') }}" class="btn btn-light btn-sm">Reset</a>
            @endif
          </form>
        </div>
      </div>

      <div class="jl-table-wrap">
        <table class="table table-hover jl-table-min-md" id="table-booking-list">
          <thead>
            <tr>
              <th>Pemesan</th>
              <th>Unit kamar</th>
              <th>Periode &amp; biaya</th>
              <th>Bukti</th>
              <th>Status</th>
              <th class="text-end"><span class="visually-hidden">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @forelse($bookings as $item)
              @php
                $roomName = $item->productKamarKosan->room ?? '—';
                $roomLabel = $roomName !== '—' && !str_starts_with(strtolower($roomName), 'kamar') ? 'Kamar ' . $roomName : $roomName;
              @endphp
              <tr>
                <td>
                  <div class="jl-cell-title">{{ $item->name }}</div>
                  <div class="jl-cell-sub">
                    <a href="https://wa.me/{{ $item->whatsapp_number }}" target="_blank" rel="noopener" class="text-success fw-medium">{{ $item->telp }}</a>
                    · {{ $item->email }}
                  </div>
                </td>
                <td>
                  <div class="jl-cell-title fw-medium">{{ $roomLabel }}</div>
                  <div class="jl-cell-sub">{{ $item->payment_method_label ?? ucfirst($item->payment_method ?? 'Transfer') }}</div>
                </td>
                <td class="jl-num text-nowrap">
                  <div class="jl-cell-title">Rp {{ number_format((float) $item->total_price, 0, ',', '.') }}</div>
                  <div class="jl-cell-sub">
                    {{ \Carbon\Carbon::parse($item->start_date)->isoFormat('D MMM') }} – {{ \Carbon\Carbon::parse($item->end_date)->isoFormat('D MMM Y') }}
                  </div>
                </td>
                <td>
                  @if($item->proof_of_transfer)
                    <button type="button" class="btn btn-light btn-xs" data-bs-toggle="modal" data-bs-target="#modalProof{{ $item->id }}">
                      <i class="bi bi-image"></i> Bukti
                    </button>
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
                <td>
                  <x-admin.status-badge type="booking" :status="$item->status" />
                  <div class="jl-cell-sub mt-1">
                    @if($item->status === 'pending')
                      {{ $item->created_at ? $item->created_at->diffForHumans(null, true) : '—' }}
                    @else
                      {{ $item->processedBy->name ?? 'Admin' }}
                    @endif
                  </div>
                </td>
                <td class="text-end text-nowrap">
                  @if($item->status === 'pending')
                    <div class="jl-row-actions">
                      <button type="button" class="jl-link-action is-success" data-bs-toggle="modal" data-bs-target="#modalApprove{{ $item->id }}">
                        <i class="bi bi-check2-circle"></i> Terima
                      </button>
                      <button type="button" class="jl-link-action is-danger" data-bs-toggle="modal" data-bs-target="#modalReject{{ $item->id }}">
                        <i class="bi bi-x-circle"></i> Tolak
                      </button>
                    </div>
                  @else
                    <button type="button" class="jl-link-action is-muted" data-bs-toggle="modal" data-bs-target="#modalDetail{{ $item->id }}">
                      <i class="bi bi-eye"></i> Detail
                    </button>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6">
                  <x-admin.empty-state icon="bi-inbox" title="Tidak ada transaksi booking" description="Belum ada permintaan booking pada kategori filter ini." />
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($bookings->total() > 0)
        <div class="jl-pagination">
          <span>Menampilkan {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }} dari {{ $bookings->total() }} booking</span>
          {{ $bookings->appends(request()->except('page'))->links('pagination::bootstrap-5') }}
        </div>
      @endif
    </section>
  </div>
</div>

@foreach($bookings as $item)
  @if($item->proof_of_transfer)
    <div class="modal fade" id="modalProof{{ $item->id }}" tabindex="-1" aria-labelledby="modalProofTitle{{ $item->id }}" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title" id="modalProofTitle{{ $item->id }}">Bukti transfer: {{ $item->name }}</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body text-center">
            <img data-proof-src="{{ route('admin.booking.proof', $item->id) }}" alt="Bukti Transfer {{ $item->name }}" loading="lazy" class="img-fluid rounded border lazy-proof-img" style="max-height: 380px; object-fit: contain;">
          </div>
          <div class="modal-footer justify-content-between">
            <a href="{{ route('admin.booking.proof', $item->id) }}" target="_blank" rel="noopener" class="btn btn-light btn-sm">
              <i class="bi bi-box-arrow-up-right"></i> Buka gambar asli
            </a>
            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
          </div>
        </div>
      </div>
    </div>
  @endif

  @if($item->status === 'pending')
    <div class="modal fade" id="modalApprove{{ $item->id }}" tabindex="-1" aria-labelledby="modalApproveTitle{{ $item->id }}" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title" id="modalApproveTitle{{ $item->id }}">Setujui booking?</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="text-muted mb-0">
              Pemesanan atas nama <strong class="text-dark">{{ $item->name }}</strong> akan diverifikasi dan tamu terdaftar sebagai penghuni aktif.
            </p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
            <form action="{{ route('admin.booking.approve', $item->id) }}" method="POST" class="m-0" data-submit-loading="Menyetujui...">
              @csrf
              @method('PUT')
              <button type="submit" class="btn btn-primary">Ya, setujui</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="modal fade" id="modalReject{{ $item->id }}" tabindex="-1" aria-labelledby="modalRejectTitle{{ $item->id }}" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title text-danger" id="modalRejectTitle{{ $item->id }}">Tolak permintaan booking</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <form action="{{ route('admin.booking.reject', $item->id) }}" method="POST" data-submit-loading="Menolak...">
            @csrf
            @method('PUT')
            <div class="modal-body">
              <p class="text-muted fs-8 mb-3">
                Tolak booking <strong class="text-dark">{{ $item->name }}</strong> dan catat alasan penolakan:
              </p>

              <div class="jl-field">
                <label for="presetSelect{{ $item->id }}" class="form-label">Alasan penolakan <span class="req" aria-hidden="true">*</span></label>
                <select name="reason_preset" class="form-select" id="presetSelect{{ $item->id }}" onchange="handleRejectPresetChange('{{ $item->id }}')">
                  <option value="Bukti transfer tidak valid / struk fiktif">Bukti transfer tidak valid / struk fiktif</option>
                  <option value="Nominal transfer tidak sesuai tarif sewa">Nominal transfer tidak sesuai tarif sewa</option>
                  <option value="Kamar telah terisi / dipesan secara offline">Kamar telah terisi / dipesan secara offline</option>
                  <option value="Calon penghuni tidak dapat dihubungi via WA/Telp">Calon penghuni tidak dapat dihubungi via WA/Telp</option>
                  <option value="other">Alasan lainnya (tulis catatan bebas)</option>
                </select>
              </div>

              <div class="jl-field mb-0">
                <label for="customReason{{ $item->id }}" class="form-label">Catatan tambahan <span class="text-muted fw-normal">(opsional)</span></label>
                <textarea name="rejection_reason" id="customReason{{ $item->id }}" rows="2" class="form-control" placeholder="Rincian catatan jika diperlukan..."></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-danger">Tolak booking</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  <div class="modal fade" id="modalDetail{{ $item->id }}" tabindex="-1" aria-labelledby="modalDetailTitle{{ $item->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="modalDetailTitle{{ $item->id }}">Detail transaksi: {{ $item->name }}</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-4">
            <div class="col-md-6">
              <div class="fs-8 fw-semibold text-muted mb-3">Data pemesan &amp; pesanan</div>
              <dl class="jl-dl">
                <div><dt>Nama lengkap</dt><dd>{{ $item->name }}</dd></div>
                <div>
                  <dt>WhatsApp</dt>
                  <dd><a href="https://wa.me/{{ $item->whatsapp_number }}" target="_blank" rel="noopener" class="text-success">{{ $item->telp }}</a></dd>
                </div>
                <div><dt>Email</dt><dd class="text-break">{{ $item->email }}</dd></div>
                <div>
                  <dt>Unit kamar</dt>
                  <dd>
                    @php
                      $modalRoomName = $item->productKamarKosan->room ?? '—';
                      $modalRoomLabel = $modalRoomName !== '—' && !str_starts_with(strtolower($modalRoomName), 'kamar') ? 'Kamar ' . $modalRoomName : $modalRoomName;
                    @endphp
                    <span class="badge badge-subtle-primary">{{ $modalRoomLabel }}</span>
                  </dd>
                </div>
                <div><dt>Periode sewa</dt><dd class="jl-num">{{ \Carbon\Carbon::parse($item->start_date)->isoFormat('D MMM Y') }} – {{ \Carbon\Carbon::parse($item->end_date)->isoFormat('D MMM Y') }}</dd></div>
                <div><dt>Total pembayaran</dt><dd class="jl-num fw-semibold">Rp {{ number_format((float) $item->total_price, 0, ',', '.') }}</dd></div>
                <div><dt>Metode bayar</dt><dd>{{ $item->payment_method_label ?? ucfirst($item->payment_method ?? 'Transfer') }}</dd></div>
              </dl>

              @if($item->proof_of_transfer)
                <div class="mt-3 pt-3 border-top">
                  <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fs-8 text-muted">Bukti pembayaran</span>
                    <a href="{{ route('admin.booking.proof', $item->id) }}" target="_blank" rel="noopener" class="btn btn-xs btn-light">Lihat gambar asli</a>
                  </div>
                  <img data-proof-src="{{ route('admin.booking.proof', $item->id) }}" alt="Bukti" loading="lazy" class="img-fluid rounded border lazy-proof-img" style="max-height: 120px; object-fit: contain;">
                </div>
              @endif
            </div>

            <div class="col-md-6">
              <div class="fs-8 fw-semibold text-muted mb-3">Rekam jejak pengelola</div>
              <div class="p-3 rounded bg-light border mb-3 d-flex align-items-center justify-content-between">
                <span class="fs-8 text-muted">Status transaksi</span>
                <x-admin.status-badge type="booking" :status="$item->status" />
              </div>

              <ul class="jl-timeline">
                <li>
                  <div class="jl-timeline-time">{{ $item->created_at ? $item->created_at->translatedFormat('d F Y, H:i') : '—' }}</div>
                  <div class="jl-timeline-title">Permintaan booking dibuat</div>
                </li>
                @if($item->processed_at || $item->processed_by)
                  <li>
                    <div class="jl-timeline-time">{{ $item->processed_at ? $item->processed_at->translatedFormat('d F Y, H:i') : ($item->updated_at ? $item->updated_at->translatedFormat('d F Y, H:i') : '—') }}</div>
                    <div class="jl-timeline-title">{{ $item->status === 'approved' ? 'Disetujui' : 'Ditolak' }} oleh {{ $item->processedBy->name ?? 'Admin Sistem' }}</div>
                    @if($item->status === 'reject')
                      <div class="jl-timeline-detail text-danger mt-1">{{ $item->rejection_reason ?? 'Tidak ada keterangan spesifik.' }}</div>
                    @endif
                  </li>
                @else
                  <li>
                    <div class="jl-timeline-title">Menunggu tindakan admin</div>
                    <div class="jl-timeline-detail">Belum ada verifikasi yang dilakukan.</div>
                  </li>
                @endif
              </ul>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>
@endforeach

@push('scripts')
  <script>
    document.addEventListener('show.bs.modal', function (event) {
      const modal = event.target;
      if (!modal) return;
      modal.querySelectorAll('img.lazy-proof-img[data-proof-src]').forEach(function (img) {
        if (!img.getAttribute('src')) {
          img.setAttribute('src', img.dataset.proofSrc);
        }
      });
    });

    function handleRejectPresetChange(id) {
      const select = document.getElementById('presetSelect' + id);
      const textarea = document.getElementById('customReason' + id);
      if (select && textarea) {
        if (select.value === 'other') {
          textarea.value = '';
          textarea.focus();
        } else {
          textarea.value = select.value;
        }
      }
    }
  </script>
@endpush

@endsection
