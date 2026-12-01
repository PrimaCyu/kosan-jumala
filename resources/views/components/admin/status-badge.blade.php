{{-- Status badge terpusat: type="room" (terisi|tersedia|kosong|pending|tidak_tersedia) atau type="booking" (approved|pending|reject) --}}
@props(['status', 'type' => 'room'])

@php
  $map = [
    'room' => [
      'terisi'         => ['Terisi', 'primary'],
      'tersedia'       => ['Tersedia', 'success'],
      'kosong'         => ['Tersedia', 'success'],
      'pending'        => ['Menunggu', 'warning'],
      'tidak_tersedia' => ['Tidak tersedia', 'secondary'],
    ],
    'booking' => [
      'approved' => ['Disetujui', 'success'],
      'pending'  => ['Menunggu', 'warning'],
      'reject'   => ['Ditolak', 'danger'],
    ],
  ];
  [$label, $tone] = $map[$type][$status] ?? [ucfirst((string) $status), 'secondary'];
@endphp

<span {{ $attributes->class(['badge', 'badge-subtle-' . $tone]) }}>
  <span class="jl-status-dot" aria-hidden="true"></span>
  {{ $label }}
</span>
