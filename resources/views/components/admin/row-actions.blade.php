{{-- Menu aksi baris tabel (ellipsis). Isi slot dengan <a class="dropdown-item"> / <form><button class="dropdown-item">. --}}
@props(['label' => 'Aksi'])

<div class="dropdown jl-row-actions">
  <button type="button" class="jl-icon-btn-sm" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false" aria-label="{{ $label }}">
    <i class="bi bi-three-dots-vertical"></i>
  </button>
  <div class="dropdown-menu dropdown-menu-end" style="min-width: 11.5rem;">
    {{ $slot }}
  </div>
</div>
