@extends('backend.dashboard.main')
@section('title', 'Kamar')
@section('content')

@php
  $statusFilter = $statusFilter ?? 'semua';
  $keep = request()->except(['status', 'page']);
  $tabs = [
    ['label' => 'Semua',          'count' => $kpiStats['total_kamar'] ?? 0,          'active' => $statusFilter === 'semua',          'href' => route('admin.kamar.index', $keep)],
    ['label' => 'Tersedia',       'count' => $kpiStats['tersedia_kamar'] ?? 0,       'active' => $statusFilter === 'tersedia',       'href' => route('admin.kamar.index', $keep + ['status' => 'tersedia'])],
    ['label' => 'Terisi',         'count' => $kpiStats['terisi_kamar'] ?? 0,         'active' => $statusFilter === 'terisi',         'href' => route('admin.kamar.index', $keep + ['status' => 'terisi'])],
    ['label' => 'Menunggu',       'count' => $kpiStats['pending_kamar'] ?? 0,        'active' => $statusFilter === 'pending',        'href' => route('admin.kamar.index', $keep + ['status' => 'pending'])],
    ['label' => 'Tidak tersedia', 'count' => $kpiStats['tidak_tersedia_kamar'] ?? 0, 'active' => $statusFilter === 'tidak_tersedia', 'href' => route('admin.kamar.index', $keep + ['status' => 'tidak_tersedia'])],
  ];
  $isFiltered = request()->filled('status') || request()->filled('search');
@endphp

<x-admin.page-header title="Kamar" description="Kelola unit kamar, harga sewa, fasilitas, foto, dan ketersediaan.">
  <x-slot:actions>
    <a href="{{ route('admin.kamar.create') }}" class="btn btn-primary">
      <i class="bi bi-plus-lg"></i> Tambah kamar
    </a>
  </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
  <div class="container-fluid">

    @include('backend.dashboard.kosan.kamar.partials.alerts')

    <x-admin.tabs :items="$tabs" :floating="true" />

    <section class="jl-section">
      <div class="jl-toolbar">
        <div class="jl-toolbar-start">
          <h2 class="jl-section-title">Daftar unit ({{ $kamar_kosan->total() }})</h2>
        </div>
        <div class="jl-toolbar-end">
          <form action="{{ route('admin.kamar.index') }}" method="GET" class="d-flex align-items-center gap-2 m-0" role="search">
            @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <div class="jl-search">
              <i class="bi bi-search"></i>
              <input type="search" name="search" class="form-control" placeholder="Cari kamar, tipe, fasilitas…" value="{{ request('search') }}" autocomplete="off" aria-label="Cari kamar">
            </div>
            @if($isFiltered)
              <a href="{{ route('admin.kamar.index') }}" class="btn btn-light btn-sm">Reset</a>
            @endif
          </form>
        </div>
      </div>

      <div class="jl-table-wrap">
        <table class="table table-hover jl-table-min-lg">
          <thead>
            <tr>
              <th>Kamar</th>
              <th>Tipe &amp; ukuran</th>
              <th>Harga sewa</th>
              <th>Fasilitas</th>
              <th>Status</th>
              <th class="text-end"><span class="visually-hidden">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @forelse($kamar_kosan as $item)
              @php
                $monthly  = $item->monthly_price;
                $yearly   = $item->yearly_price;
                $rawPrice = $monthly ? (float) $monthly->price : 0;
                $disc     = $monthly && (float) $monthly->discount > 0 ? (float) $monthly->discount : (float) ($item->cumulative_discount ?? 0);
                $netPrice = ($rawPrice > 0 && $disc > 0)
                    ? ($disc <= 100 ? $rawPrice * (1 - $disc / 100) : max(0, $rawPrice - $disc))
                    : $rawPrice;
                $fasilitasArr = array_values(array_filter(array_map('trim', explode(',', $item->fasilitas ?? ''))));
                $status = $item->room_status;
              @endphp
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-3">
                    @if($item->primary_image)
                      <img src="{{ asset('storage/' . $item->primary_image->image) }}" alt="" class="jl-thumb" loading="lazy">
                    @else
                      <span class="jl-thumb jl-thumb-placeholder"><i class="bi bi-image"></i></span>
                    @endif
                    <div class="min-w-0">
                      <a href="{{ route('admin.kamar.show', $item->id) }}" class="jl-cell-title">{{ $item->room }}</a>
                      <div class="jl-cell-sub">
                        {{ $item->productKamarImageKosan->count() }} foto
                        @if($item->has_video) · video @endif
                        · {{ number_format($item->views ?? 0) }} dilihat
                      </div>
                    </div>
                  </div>
                </td>
                <td>
                  <div class="jl-cell-title fw-medium">{{ $item->tipe_kamar ?: 'Standard' }}</div>
                  <div class="jl-cell-sub">{{ $item->luas_kamar ?: '—' }}@if($item->lantai) · {{ $item->lantai }}@endif</div>
                </td>
                <td class="jl-num text-nowrap">
                  @if($rawPrice > 0)
                    <div class="jl-cell-title">Rp {{ number_format($netPrice, 0, ',', '.') }}<span class="text-muted fw-normal"> /bln</span></div>
                    @if($disc > 0)
                      <div class="jl-cell-sub"><s>Rp {{ number_format($rawPrice, 0, ',', '.') }}</s> · diskon {{ round($disc) }}%</div>
                    @elseif($yearly)
                      <div class="jl-cell-sub">Rp {{ number_format((float) $yearly->price, 0, ',', '.') }} /thn</div>
                    @endif
                  @else
                    <span class="badge badge-subtle-secondary">Belum diatur</span>
                  @endif
                </td>
                <td style="max-width: 14rem;">
                  @if(!empty($fasilitasArr))
                    <div class="d-flex flex-wrap gap-1">
                      @foreach(array_slice($fasilitasArr, 0, 2) as $fas)
                        <span class="badge badge-subtle-secondary">{{ $fas }}</span>
                      @endforeach
                      @if(count($fasilitasArr) > 2)
                        <span class="badge badge-subtle-secondary">+{{ count($fasilitasArr) - 2 }}</span>
                      @endif
                    </div>
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
                <td class="text-nowrap">
                  <x-admin.status-badge :status="$status" />
                  @if($status === 'terisi' && $item->active_tenant)
                    <div class="jl-cell-sub mt-1">{{ Str::limit($item->active_tenant->name, 18) }} · s/d {{ \Carbon\Carbon::parse($item->active_tenant->end_date)->format('d M y') }}</div>
                  @elseif($status === 'pending' && $item->pending_tenant)
                    <div class="jl-cell-sub mt-1">{{ Str::limit($item->pending_tenant->name, 18) }}</div>
                  @endif
                </td>
                <td class="text-end text-nowrap">
                  <div class="jl-row-actions">
                    <a href="{{ route('admin.kamar.show', $item->id) }}" class="jl-link-action is-muted">
                      <i class="bi bi-eye"></i> Detail
                    </a>
                    <a href="{{ route('admin.kamar.edit', $item->id) }}" class="jl-link-action">
                      <i class="bi bi-pencil-square"></i> Edit
                    </a>
                    <x-admin.row-actions>
                      @if($item->isBookable())
                        <a href="{{ route('kamar.detail', $item->id) }}" target="_blank" rel="noopener" class="dropdown-item"><i class="bi bi-box-arrow-up-right"></i>Lihat di website</a>
                      @endif
                      <form action="{{ route('admin.kamar.toggle-status', $item->id) }}" method="POST" class="m-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="dropdown-item">
                          @if($item->isBookable())
                            <i class="bi bi-pause-circle"></i>Nonaktifkan
                          @else
                            <i class="bi bi-play-circle"></i>Aktifkan
                          @endif
                        </button>
                      </form>
                      <div class="dropdown-divider"></div>
                      <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteKamar{{ $item->id }}"><i class="bi bi-trash3"></i>Hapus</button>
                    </x-admin.row-actions>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6">
                  <x-admin.empty-state icon="bi-door-closed" title="Tidak ada kamar ditemukan"
                    :description="$isFiltered ? 'Tidak ada kamar yang cocok dengan pencarian atau filter saat ini.' : 'Tambahkan kamar pertama untuk mulai mengelola dan menampilkannya di website.'">
                    @if($isFiltered)
                      <a href="{{ route('admin.kamar.index') }}" class="btn btn-light btn-sm">Reset filter</a>
                    @else
                      <a href="{{ route('admin.kamar.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah kamar</a>
                    @endif
                  </x-admin.empty-state>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($kamar_kosan->total() > 0)
        <div class="jl-pagination">
          <span>Menampilkan {{ $kamar_kosan->firstItem() }}–{{ $kamar_kosan->lastItem() }} dari {{ $kamar_kosan->total() }} kamar</span>
          {{ $kamar_kosan->links('pagination::bootstrap-5') }}
        </div>
      @endif
    </section>

  </div>
</div>

@foreach($kamar_kosan as $item)
  <div class="modal fade" id="modalDeleteKamar{{ $item->id }}" tabindex="-1" aria-labelledby="modalDeleteKamarTitle{{ $item->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="modalDeleteKamarTitle{{ $item->id }}">Hapus {{ $item->room }}?</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <p class="mb-0 text-muted">
            @if($item->active_tenant)
              Kamar ini sedang ditempati oleh <strong class="text-dark">{{ $item->active_tenant->name }}</strong> sehingga tidak dapat dihapus.
            @else
              Kamar akan dihapus dari katalog aktif. Riwayat booking lama tetap tersimpan.
            @endif
          </p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          @if(!$item->active_tenant)
            <form action="{{ route('admin.kamar.destroy', $item->id) }}" method="POST" class="m-0">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-danger">Hapus</button>
            </form>
          @endif
        </div>
      </div>
    </div>
  </div>
@endforeach

@endsection
