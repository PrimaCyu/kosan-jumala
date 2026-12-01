@extends('backend.dashboard.main')
@section('title', 'Kelola Sosial Media')
@section('content')

<x-admin.page-header title="Kelola Sosial Media" description="Atur tautan profil sosial media resmi dan saluran komunikasi Jumala Living.">
  <x-slot:actions>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahSosialMedia">
      <i class="bi bi-plus-lg"></i> Tambah sosial media
    </button>
  </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
  <div class="container-fluid">
    @include('backend.dashboard.kosan.kamar.partials.alerts')

    <section class="jl-section">
      <div class="jl-toolbar">
        <div class="jl-toolbar-start">
          <h2 class="jl-section-title">Daftar platform ({{ $sosialMedias->total() }})</h2>
        </div>
        <div class="jl-toolbar-end">
          <div class="jl-search">
            <i class="bi bi-search"></i>
            <input type="search" id="admin-search-sosial-media" class="form-control" placeholder="Cari platform…" value="{{ request('search') }}" autocomplete="off" aria-label="Cari platform sosial media">
          </div>
        </div>
      </div>

      <div class="jl-table-wrap">
        <table class="table table-hover jl-table-min-md" id="table-sosial-media-list">
          <thead>
            <tr>
              <th>Platform</th>
              <th>Tautan / URL</th>
              <th class="text-end"><span class="visually-hidden">Aksi</span></th>
            </tr>
          </thead>
          <tbody id="sosial-media-tbody">
            @forelse($sosialMedias as $item)
              @php
                $titleLower = strtolower($item->title);
                $icon = 'bi-globe';
                if (str_contains($titleLower, 'instagram') || $titleLower === 'ig') $icon = 'bi-instagram';
                elseif (str_contains($titleLower, 'facebook') || $titleLower === 'fb') $icon = 'bi-facebook';
                elseif (str_contains($titleLower, 'tiktok')) $icon = 'bi-tiktok';
                elseif (str_contains($titleLower, 'youtube') || $titleLower === 'yt') $icon = 'bi-youtube';
                elseif (str_contains($titleLower, 'whatsapp') || $titleLower === 'wa') $icon = 'bi-whatsapp';
                elseif (str_contains($titleLower, 'twitter') || $titleLower === 'x') $icon = 'bi-twitter-x';
                elseif (str_contains($titleLower, 'telegram')) $icon = 'bi-telegram';
                elseif (str_contains($titleLower, 'linkedin')) $icon = 'bi-linkedin';
                elseif (str_contains($titleLower, 'discord')) $icon = 'bi-discord';
              @endphp
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2.5">
                    <span class="jl-icon-chip"><i class="bi {{ $icon }}"></i></span>
                    <span class="jl-cell-title">{{ $item->title }}</span>
                  </div>
                </td>
                <td>
                  <a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer" class="fs-8 fw-medium">
                    {{ $item->url }} <i class="bi bi-box-arrow-up-right ms-1" style="font-size: .7rem;"></i>
                  </a>
                </td>
                <td class="text-end text-nowrap">
                  <div class="jl-row-actions">
                    <button type="button" class="jl-link-action" data-bs-toggle="modal" data-bs-target="#modalEditSosialMedia{{ $item->id }}">
                      <i class="bi bi-pencil-square"></i> Edit
                    </button>
                    <button type="button" class="jl-link-action is-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteSosialMedia{{ $item->id }}" aria-label="Hapus {{ $item->title }}">
                      <i class="bi bi-trash3"></i> Hapus
                    </button>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="3">
                  <x-admin.empty-state icon="bi-share" title="Belum ada tautan sosial media" description="Tambahkan kontak WhatsApp, Instagram, atau TikTok resmi Jumala Living." />
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($sosialMedias->total() > 0)
        <div class="jl-pagination">
          <span>Menampilkan {{ $sosialMedias->firstItem() }}–{{ $sosialMedias->lastItem() }} dari {{ $sosialMedias->total() }} platform</span>
          {{ $sosialMedias->links('pagination::bootstrap-5') }}
        </div>
      @endif
    </section>
  </div>
</div>

<!-- Modal Tambah Sosial Media -->
<div class="modal fade" id="modalTambahSosialMedia" tabindex="-1" aria-labelledby="modalTambahSosialMediaLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="modalTambahSosialMediaLabel">Tambah sosial media</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form action="{{ route('admin.sosial.media.insert') }}" method="POST">
        @csrf
        <div class="modal-body">
          <div class="jl-field">
            <label for="title_tambah" class="form-label">Nama platform <span class="req" aria-hidden="true">*</span></label>
            <input type="text" name="title" id="title_tambah" class="form-control" placeholder="Contoh: Instagram / WhatsApp / TikTok" required>
          </div>
          <div class="jl-field mb-0">
            <label for="url_tambah" class="form-label">URL / link lengkap <span class="req" aria-hidden="true">*</span></label>
            <input type="url" name="url" id="url_tambah" class="form-control" placeholder="https://instagram.com/jumalaliving" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

@foreach($sosialMedias as $item)
  <div class="modal fade" id="modalEditSosialMedia{{ $item->id }}" tabindex="-1" aria-labelledby="modalEditSosialMediaLabel{{ $item->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="modalEditSosialMediaLabel{{ $item->id }}">Edit: {{ $item->title }}</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form action="{{ route('admin.sosial.media.update', $item->id) }}" method="POST">
          @csrf
          @method('PUT')
          <div class="modal-body">
            <div class="jl-field">
              <label for="title_edit_{{ $item->id }}" class="form-label">Nama platform <span class="req" aria-hidden="true">*</span></label>
              <input type="text" name="title" id="title_edit_{{ $item->id }}" class="form-control" value="{{ $item->title }}" required>
            </div>
            <div class="jl-field mb-0">
              <label for="url_edit_{{ $item->id }}" class="form-label">URL / link lengkap <span class="req" aria-hidden="true">*</span></label>
              <input type="url" name="url" id="url_edit_{{ $item->id }}" class="form-control" value="{{ $item->url }}" required>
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

  <div class="modal fade" id="modalDeleteSosialMedia{{ $item->id }}" tabindex="-1" aria-labelledby="modalDeleteSosialMediaLabel{{ $item->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="modalDeleteSosialMediaLabel{{ $item->id }}">Hapus sosial media?</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <p class="text-muted mb-0">Yakin ingin menghapus <strong class="text-dark">{{ $item->title }}</strong>?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <form action="{{ route('admin.sosial.media.delete', $item->id) }}" method="POST" class="m-0">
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
  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, function(ch) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[ch];
    });
  }

  document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('admin-search-sosial-media');
    const tbody = document.getElementById('sosial-media-tbody');
    let searchTimeout = null;

    const urlParams = new URLSearchParams(window.location.search);
    const modalToOpen = urlParams.get('open_modal');
    if (modalToOpen && /^modal(Edit|Delete)SosialMedia\d+$/.test(modalToOpen)) {
      const targetModalEl = document.getElementById(modalToOpen);
      if (targetModalEl && window.bootstrap && window.bootstrap.Modal) {
        new window.bootstrap.Modal(targetModalEl).show();
        urlParams.delete('open_modal');
        const cleanQs = urlParams.toString();
        window.history.replaceState({}, '', window.location.pathname + (cleanQs ? '?' + cleanQs : ''));
      }
    }

    if (searchInput && tbody) {
      tbody.addEventListener('click', function(e) {
        const trigger = e.target.closest('[data-bs-toggle="modal"]');
        if (!trigger) return;
        const targetSel = trigger.getAttribute('data-bs-target');
        if (targetSel && !document.querySelector(targetSel)) {
          e.preventDefault();
          e.stopPropagation();
          const modalId = targetSel.replace(/^#/, '');
          window.location.href = `{{ route('admin.sosial.media.index') }}?search=${encodeURIComponent(searchInput.value.trim())}&open_modal=${encodeURIComponent(modalId)}`;
        }
      });

      searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
          fetch(`{{ route('admin.sosial.media.search.ajax') }}?search=${encodeURIComponent(query)}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
          })
          .then(r => r.json())
          .then(res => {
            tbody.innerHTML = '';
            const items = res.data || [];
            if (items.length === 0) {
              tbody.innerHTML = `<tr><td colspan="3" class="text-center text-muted py-5">Data sosial media tidak ditemukan.</td></tr>`;
              return;
            }
            items.forEach(item => {
              const safeId = parseInt(item.id, 10) || 0;
              const safeTitle = escapeHtml(item.title);
              const rawUrl = String(item.url || '').trim();
              const safeHref = /^https?:\/\//i.test(rawUrl) ? escapeHtml(rawUrl) : '#';
              const safeUrlText = escapeHtml(rawUrl);

              const tr = document.createElement('tr');
              tr.innerHTML = `
                <td><div class="d-flex align-items-center gap-2.5"><span class="jl-icon-chip"><i class="bi bi-share"></i></span><span class="jl-cell-title">${safeTitle}</span></div></td>
                <td><a href="${safeHref}" target="_blank" rel="noopener noreferrer" class="fs-8 fw-medium">${safeUrlText} <i class="bi bi-box-arrow-up-right ms-1" style="font-size:.7rem;"></i></a></td>
                <td class="text-end text-nowrap">
                  <div class="jl-row-actions">
                    <button type="button" class="jl-link-action" data-bs-toggle="modal" data-bs-target="#modalEditSosialMedia${safeId}"><i class="bi bi-pencil-square"></i> Edit</button>
                    <button type="button" class="jl-link-action is-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteSosialMedia${safeId}"><i class="bi bi-trash3"></i> Hapus</button>
                  </div>
                </td>
              `;
              tbody.appendChild(tr);
            });
          })
          .catch(err => console.error('Error Live Search Sosial Media:', err));
        }, 250);
      });
    }
  });
</script>
@endpush

@endsection
