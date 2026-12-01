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

    @if(!empty($operationalAlerts) && count($operationalAlerts) > 0)
      <div class="mb-4">
        @foreach($operationalAlerts as $alert)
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
        :value="$totalKamar . ' unit'"
        :description="'Okupansi ' . $occupancyRate . '%' . ($unavailableKamar > 0 ? ' · ' . $unavailableKamar . ' nonaktif' : '')"
        :href="route('admin.kamar.index')" />

      <x-admin.stat
        label="Kamar tersedia"
        :value="$availableKamar . ' unit'"
        :description="$availableKamar > 0 ? 'Siap dipesan online' : 'Belum ada unit kosong'"
        :tone="$availableKamar > 0 ? 'success' : null"
        :href="route('admin.kamar.index', ['status' => 'tersedia'])" />

      <x-admin.stat
        label="Kamar terisi"
        :value="$occupiedKamar . ' unit'"
        :description="($pendingKamar ?? 0) > 0 ? $pendingKamar . ' menunggu verifikasi' : 'Penghuni aktif saat ini'"
        :tone="($pendingKamar ?? 0) > 0 ? 'warning' : null"
        :href="route('admin.kamar.index', ['status' => 'terisi'])" />

      <x-admin.stat
        label="Pendapatan bulan ini"
        :value="'Rp ' . number_format((float) $currentMonthRevenue, 0, ',', '.')"
        :description="'6 bln terakhir: Rp ' . number_format((float) $sixMonthTotal, 0, ',', '.')"
        :href="route('admin.booking.index', ['status' => 'approved'])" />
    </div>

    <!-- Ringkasan Data Kamar -->
    <x-admin.section title="Ringkasan kamar" description="Daftar unit kamar beserta harga sewa dan status ketersediaan terbaru." :flush="true">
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
                    <a href="{{ route('admin.kamar.show', $room->id) }}" class="btn btn-light btn-sm">Detail</a>
                    <a href="{{ route('admin.kamar.edit', $room->id) }}" class="btn btn-light btn-sm">Edit</a>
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
        <x-admin.section title="Pendapatan sewa" description="Rekap 6 bulan terakhir berdasarkan pembayaran disetujui." class="h-100 mb-0">
          <x-slot:actions>
            <span class="badge badge-subtle-gold jl-num">Total 6 bln: Rp {{ number_format($sixMonthTotal, 0, ',', '.') }}</span>
          </x-slot:actions>
          <div style="min-height: 240px; position: relative; width: 100%;">
            <canvas id="revenueChart"></canvas>
          </div>
        </x-admin.section>
      </div>

      <div class="col-12 col-lg-5">
        <x-admin.section title="Aktivitas terbaru" description="Pembaruan kamar dan transaksi terkini." class="h-100 mb-0">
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

      const labels = {!! json_encode(array_column($revenueTrend, 'month')) !!};
      const values = {!! json_encode(array_column($revenueTrend, 'revenue')) !!};

      const chartCtx = ctx.getContext('2d');
      const areaGradient = chartCtx.createLinearGradient(0, 0, 0, 240);
      areaGradient.addColorStop(0, 'rgba(198, 161, 91, 0.22)');
      areaGradient.addColorStop(1, 'rgba(198, 161, 91, 0.0)');

      new Chart(ctx, {
        type: 'line',
        data: {
          labels: labels,
          datasets: [{
            label: 'Pendapatan',
            data: values,
            borderColor: '#3B1D12',
            borderWidth: 2,
            backgroundColor: areaGradient,
            fill: true,
            tension: 0.3,
            pointBackgroundColor: '#FFFFFF',
            pointBorderColor: '#A07D34',
            pointBorderWidth: 2,
            pointRadius: 3.5,
            pointHoverRadius: 5.5,
            pointHoverBackgroundColor: '#C6A15B',
            pointHoverBorderColor: '#3B1D12',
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
              backgroundColor: '#1C1917',
              titleColor: '#E7E5E4',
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
              border: { color: '#E7E5E4' },
              ticks: { color: '#78716C', font: { family: 'Inter', size: 11 } }
            },
            y: {
              beginAtZero: true,
              grid: { color: '#F5F5F4', drawBorder: false },
              ticks: {
                color: '#78716C',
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
