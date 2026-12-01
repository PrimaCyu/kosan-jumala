@extends('backend.dashboard.main')
@section('title', 'Dashboard')
@section('content')

@php
  $sixMonthTotal = collect($revenueTrend ?? [])->sum('revenue');
  $pendCount = (int) ($pendingBookingsCount ?? 0);
@endphp

<x-admin.page-header title="Dashboard" description="Ringkasan okupansi kamar, pendapatan sewa, dan aktivitas terbaru Jumala Living.">
  <x-slot:actions>
    <a href="{{ route('admin.booking.index') }}" class="btn btn-light">
      <i class="bi bi-calendar-check"></i> Permintaan booking
      @if($pendCount > 0)
        <span class="badge badge-subtle-warning ms-1">{{ $pendCount }}</span>
      @endif
    </a>
    <a href="{{ route('admin.kamar.create') }}" class="btn btn-primary">
      <i class="bi bi-plus-lg"></i> Tambah kamar
    </a>
  </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
  <div class="container-fluid">

    @php
      $hasPendingTable = !empty($pendingBookings) && $pendingBookings->count() > 0;
      $visibleAlerts = collect($operationalAlerts ?? [])
        ->when($hasPendingTable, fn ($c) => $c->reject(fn ($a) => ($a['type'] ?? null) === 'pending_booking'))
        ->values();
    @endphp

    @if($visibleAlerts->isNotEmpty())
      <div class="mb-4">
        @foreach($visibleAlerts as $alert)
          <div class="jl-callout">
            <div class="min-w-0">
              <strong>{{ $alert['title'] }}</strong>
              <span>{{ $alert['subtitle'] }}</span>
            </div>
            <a href="{{ $alert['action_url'] }}" class="btn btn-light btn-sm flex-shrink-0">
              {{ $alert['action_label'] }} <i class="bi bi-arrow-right"></i>
            </a>
          </div>
        @endforeach
      </div>
    @endif

    <!-- 4 KPI Utama -->
    <div class="jl-stats">
      <x-admin.stat
        label="Total kamar"
        icon="bi-door-open"
        :value="$totalKamar . ' unit'"
        :progress="$occupancyRate"
        :description="'Okupansi ' . $occupancyRate . '%' . ($unavailableKamar > 0 ? ' · ' . $unavailableKamar . ' nonaktif' : '')"
        :href="route('admin.kamar.index')" />

      <x-admin.stat
        label="Kamar tersedia"
        icon="bi-check-circle"
        :value="$availableKamar . ' unit'"
        :description="$availableKamar > 0 ? 'Siap dipesan online' : 'Belum ada unit kosong'"
        :tone="$availableKamar > 0 ? 'success' : null"
        :href="route('admin.kamar.index', ['status' => 'tersedia'])" />

      <x-admin.stat
        label="Kamar terisi"
        icon="bi-person-check"
        :value="$occupiedKamar . ' unit'"
        :description="($pendingKamar ?? 0) > 0 ? $pendingKamar . ' menunggu verifikasi' : 'Penghuni aktif saat ini'"
        :tone="($pendingKamar ?? 0) > 0 ? 'warning' : null"
        :href="route('admin.kamar.index', ['status' => 'terisi'])" />

      <x-admin.stat
        label="Pendapatan bulan ini"
        icon="bi-wallet2"
        :value="'Rp ' . number_format((float) $currentMonthRevenue, 0, ',', '.')"
        :description="'6 bln terakhir: Rp ' . number_format((float) $sixMonthTotal, 0, ',', '.')"
        :href="route('admin.booking.index', ['status' => 'approved'])" />
    </div>

    @if(!empty($pendingBookings) && $pendingBookings->count() > 0)
      <x-admin.section title="Menunggu verifikasi" icon="bi-inbox" description="Permintaan booking terbaru yang memerlukan peninjauan admin." :flush="true">
        <x-slot:actions>
          <a href="{{ route('admin.booking.index', ['status' => 'pending']) }}" class="btn btn-light btn-sm">
            Buka semua ({{ $pendingBookings->count() }}) <i class="bi bi-arrow-right"></i>
          </a>
        </x-slot:actions>

        <div class="jl-table-wrap">
          <table class="table table-hover jl-table-min-md">
            <thead>
              <tr>
                <th>Pemesan</th>
                <th>Unit kamar</th>
                <th>Total tagihan</th>
                <th>Masuk</th>
                <th class="text-end"><span class="visually-hidden">Aksi</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($pendingBookings->take(4) as $pb)
                <tr>
                  <td>
                    <div class="jl-cell-title">{{ $pb->name }}</div>
                    <div class="jl-cell-sub">{{ $pb->telp }}</div>
                  </td>
                  <td>
                    <div class="jl-cell-title fw-medium">{{ $pb->productKamarKosan->room ?? 'Kamar' }}</div>
                    <div class="jl-cell-sub">{{ $pb->payment_method_label ?? ucfirst($pb->payment_method ?? 'Transfer') }}</div>
                  </td>
                  <td class="jl-num text-nowrap">
                    <div class="jl-cell-title">Rp {{ number_format((float) $pb->total_price, 0, ',', '.') }}</div>
                    <div class="jl-cell-sub">{{ $pb->created_at ? $pb->created_at->diffForHumans() : '—' }}</div>
                  </td>
                  <td class="jl-num text-nowrap">
                    {{ \Carbon\Carbon::parse($pb->start_date)->isoFormat('D MMM Y') }}
                  </td>
                  <td class="text-end text-nowrap">
                    <a href="{{ route('admin.booking.index', ['status' => 'pending']) }}" class="jl-link-action">
                      <i class="bi bi-check2-circle"></i> Tinjau
                    </a>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </x-admin.section>
    @endif

    <!-- Ringkasan Data Kamar -->
    <x-admin.section title="Ringkasan kamar" icon="bi-door-open" description="Daftar unit kamar beserta harga sewa dan status ketersediaan terbaru." :flush="true">
      <x-slot:actions>
        <a href="{{ route('admin.kamar.index') }}" class="btn btn-light btn-sm">
          Semua kamar <i class="bi bi-arrow-right"></i>
        </a>
      </x-slot:actions>

      <div class="jl-table-wrap">
        <table class="table table-hover jl-table-min-md">
          <thead>
            <tr>
              <th>Kamar</th>
              <th>Tipe &amp; ukuran</th>
              <th>Harga sewa</th>
              <th>Status</th>
              <th>Penghuni</th>
              <th class="text-end"><span class="visually-hidden">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @forelse($roomsSummary as $room)
              @php
                $monthly  = $room->monthly_price;
                $rawPrice = $monthly ? (float) $monthly->price : 0;
                $disc     = $monthly && (float) $monthly->discount > 0 ? (float) $monthly->discount : (float) ($room->cumulative_discount ?? 0);
                $netPrice = ($rawPrice > 0 && $disc > 0) ? ($disc <= 100 ? $rawPrice * (1 - $disc / 100) : max(0, $rawPrice - $disc)) : $rawPrice;
                $status   = $room->room_status;
              @endphp
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-3">
                    @if($room->primary_image)
                      <img src="{{ asset('storage/' . $room->primary_image->image) }}" alt="" class="jl-thumb" loading="lazy">
                    @else
                      <span class="jl-thumb jl-thumb-placeholder"><i class="bi bi-image"></i></span>
                    @endif
                    <div class="min-w-0">
                      <a href="{{ route('admin.kamar.show', $room->id) }}" class="jl-cell-title">{{ $room->room }}</a>
                      @if($room->lantai)
                        <div class="jl-cell-sub">{{ $room->lantai }}</div>
                      @endif
                    </div>
                  </div>
                </td>
                <td>
                  <div class="jl-cell-title fw-medium">{{ $room->tipe_kamar ?: 'Standard' }}</div>
                  <div class="jl-cell-sub">{{ $room->luas_kamar ?: '—' }}</div>
                </td>
                <td class="jl-num text-nowrap">
                  @if($rawPrice > 0)
                    <div class="jl-cell-title">Rp {{ number_format($netPrice, 0, ',', '.') }}<span class="text-muted fw-normal"> /bln</span></div>
                    @if($disc > 0)
                      <div class="jl-cell-sub"><s>Rp {{ number_format($rawPrice, 0, ',', '.') }}</s> · -{{ round($disc) }}%</div>
                    @endif
                  @else
                    <span class="badge badge-subtle-secondary">Belum diatur</span>
                  @endif
                </td>
                <td>
                  <x-admin.status-badge :status="$status" />
                </td>
                <td>
                  @if($room->active_tenant)
                    <div class="jl-cell-title fw-medium">{{ Str::limit($room->active_tenant->name, 20) }}</div>
                    <div class="jl-cell-sub">s/d {{ \Carbon\Carbon::parse($room->active_tenant->end_date)->format('d M Y') }}</div>
                  @elseif($room->pending_tenant)
                    <div class="jl-cell-title fw-medium">{{ Str::limit($room->pending_tenant->name, 20) }}</div>
                    <div class="jl-cell-sub">Menunggu verifikasi</div>
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
                <td class="text-end text-nowrap">
                  <div class="jl-row-actions">
                    <a href="{{ route('admin.kamar.show', $room->id) }}" class="jl-link-action is-muted">
                      <i class="bi bi-eye"></i> Detail
                    </a>
                    <a href="{{ route('admin.kamar.edit', $room->id) }}" class="jl-link-action">
                      <i class="bi bi-pencil-square"></i> Edit
                    </a>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6">
                  <x-admin.empty-state icon="bi-door-closed" title="Belum ada unit kamar" description="Tambahkan unit kamar pertama Jumala Living untuk mulai mengelola dan mempublikasikannya.">
                    <a href="{{ route('admin.kamar.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah kamar pertama</a>
                  </x-admin.empty-state>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </x-admin.section>

    <!-- Pendapatan & Aktivitas Terbaru -->
    <div class="row g-4">
      <div class="col-12 col-lg-7">
        <x-admin.section title="Pendapatan sewa" icon="bi-graph-up-arrow" description="Rekap 6 bulan terakhir berdasarkan pembayaran disetujui." class="h-100 mb-0">
          <x-slot:actions>
            <span class="badge badge-subtle-gold jl-num">Total 6 bln: Rp {{ number_format($sixMonthTotal, 0, ',', '.') }}</span>
          </x-slot:actions>
          <div style="min-height: 240px; position: relative; width: 100%;">
            <canvas id="revenueChart"></canvas>
          </div>
        </x-admin.section>
      </div>

      <div class="col-12 col-lg-5">
        <x-admin.section title="Aktivitas terbaru" icon="bi-clock-history" description="Pembaruan kamar dan transaksi terkini." class="h-100 mb-0">
          <x-slot:actions>
            <a href="{{ route('admin.booking.index') }}" class="btn btn-link fs-8">Semua booking</a>
          </x-slot:actions>

          @if(!empty($recentActivities) && count($recentActivities) > 0)
            <ul class="jl-timeline">
              @foreach($recentActivities as $act)
                <li>
                  <div class="jl-timeline-time">{{ $act['time'] }}</div>
                  <div class="jl-timeline-title">{{ $act['title'] }}</div>
                  <div class="jl-timeline-detail">{{ $act['detail'] }}</div>
                </li>
              @endforeach
            </ul>
          @else
            <x-admin.empty-state icon="bi-clock-history" title="Belum ada aktivitas" description="Aktivitas pengelolaan dan persetujuan booking akan muncul di sini." />
          @endif
        </x-admin.section>
      </div>
    </div>

  </div>
</div>

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const ctx = document.getElementById('revenueChart');
      if (!ctx) return;

      const labels = @json(array_column($revenueTrend, 'month'));
      const values = @json(array_column($revenueTrend, 'revenue'));

      const chartCtx = ctx.getContext('2d');
      const areaGradient = chartCtx.createLinearGradient(0, 0, 0, 240);
      areaGradient.addColorStop(0, 'rgba(199, 162, 84, 0.24)');
      areaGradient.addColorStop(1, 'rgba(199, 162, 84, 0.0)');

      new Chart(ctx, {
        type: 'line',
        data: {
          labels: labels,
          datasets: [{
            label: 'Pendapatan',
            data: values,
            borderColor: '#361B0E',
            borderWidth: 2,
            backgroundColor: areaGradient,
            fill: true,
            tension: 0.3,
            pointBackgroundColor: '#FFFFFF',
            pointBorderColor: '#A67E32',
            pointBorderWidth: 2,
            pointRadius: 3.5,
            pointHoverRadius: 5.5,
            pointHoverBackgroundColor: '#C7A254',
            pointHoverBorderColor: '#361B0E',
            pointHoverBorderWidth: 2,
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: '#181411',
              titleColor: '#E8E3DC',
              bodyColor: '#FFFFFF',
              padding: 10,
              cornerRadius: 8,
              displayColors: false,
              callbacks: {
                label: (context) => 'Rp ' + Number(context.raw).toLocaleString('id-ID')
              }
            }
          },
          scales: {
            x: {
              grid: { display: false },
              border: { color: '#E8E3DC' },
              ticks: { color: '#786F68', font: { family: 'Inter', size: 11 } }
            },
            y: {
              beginAtZero: true,
              grid: { color: '#F2EFEA', drawBorder: false },
              ticks: {
                color: '#786F68',
                font: { family: 'Inter', size: 11 },
                callback: (value) => value >= 1000000 ? 'Rp ' + (value / 1000000).toFixed(1) + ' jt' : (value >= 1000 ? 'Rp ' + (value / 1000).toFixed(0) + ' rb' : 'Rp ' + value)
              }
            }
          }
        }
      });
    });
  </script>
@endpush

@endsection
