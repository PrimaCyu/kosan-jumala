@extends('backend.dashboard.main')
@section('title', 'Testimoni')
@section('content')

@push('styles')
<style>
  .rating-star-options { display: flex; flex-direction: row-reverse; justify-content: flex-end; gap: 6px; }
  .rating-star-options input[type="radio"] { display: none; }
  .rating-star-options label { cursor: pointer; font-size: 1.5rem; color: var(--gray-300); transition: color .15s ease, transform .15s ease; }
  .rating-star-options label:hover,
  .rating-star-options label:hover ~ label,
  .rating-star-options input[type="radio"]:checked ~ label { color: #f59e0b; transform: scale(1.06); }
</style>
@endpush

<x-admin.page-header title="Testimoni" description="Kelola ulasan kepuasan, pengalaman penghuni kos, dan rating bintang.">
  <x-slot:actions>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahTestimoni">
      <i class="bi bi-plus-lg"></i> Tambah testimoni
    </button>
  </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
  <div class="container-fluid">
    @include('backend.dashboard.kosan.kamar.partials.alerts')

    <section class="jl-section">
      <div class="jl-toolbar">
        <div class="jl-toolbar-start">
          <h2 class="jl-section-title">Daftar testimoni ({{ $testimonis->total() }})</h2>
        </div>
        <div class="jl-toolbar-end">
          <div class="jl-search">
            <i class="bi bi-search"></i>
            <input type="search" id="admin-search-testimoni" class="form-control" placeholder="Cari nama pelanggan…" value="{{ request('search') }}" autocomplete="off" aria-label="Cari testimoni">
          </div>
        </div>
      </div>

      <div class="jl-table-wrap">
        <table class="table table-hover jl-table-min-md" id="table-testimoni-list">
          <thead>
            <tr>
              <th>Pelanggan</th>
              <th>Rating</th>
              <th>Ulasan</th>
              <th class="text-end"><span class="visually-hidden">Aksi</span></th>
            </tr>
          </thead>
          <tbody id="testimoni-tbody">
            @forelse($testimonis as $item)
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-3">
                    @if($item->image_profile)
                      <img src="{{ asset('storage/' . $item->image_profile) }}" alt="{{ $item->name }}" class="rounded-circle border" style="width: 36px; height: 36px; object-fit: cover;">
                    @else
                      <span class="jl-avatar-sm">{{ strtoupper(substr($item->name, 0, 1)) }}</span>
                    @endif
                    <div class="jl-cell-title">{{ $item->name }}</div>
                  </div>
                </td>
                <td class="text-nowrap">
                  <div class="text-warning fs-8 d-inline-flex align-items-center gap-1">
                    @for($i = 1; $i <= 5; $i++)
                      <i class="bi {{ $i <= $item->rating ? 'bi-star-fill' : 'bi-star text-muted opacity-25' }}"></i>
                    @endfor
                    <span class="ms-1 text-dark fw-semibold tabular-nums">({{ $item->rating }}/5)</span>
                  </div>
                </td>
                <td>
                  @if($item->review)
                    <span class="jl-cell-sub">"{{ Str::limit($item->review, 85) }}"</span>
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
                <td class="text-end text-nowrap">
                  <div class="jl-row-actions">
                    <button type="button" class="jl-link-action" data-bs-toggle="modal" data-bs-target="#modalEditTestimoni{{ $item->id }}">
                      <i class="bi bi-pencil-square"></i> Edit
                    </button>
                    <button type="button" class="jl-link-action is-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteTestimoni{{ $item->id }}" aria-label="Hapus testimoni {{ $item->name }}">
                      <i class="bi bi-trash3"></i> Hapus
                    </button>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="4">
                  <x-admin.empty-state icon="bi-chat-square-quote" title="Belum ada testimoni" description="Tambahkan ulasan penghuni untuk ditampilkan di halaman utama Jumala Living." />
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($testimonis->total() > 0)
        <div class="jl-pagination">
          <span>Menampilkan {{ $testimonis->firstItem() }}–{{ $testimonis->lastItem() }} dari {{ $testimonis->total() }} testimoni</span>
          {{ $testimonis->links('pagination::bootstrap-5') }}
        </div>
      @endif
    </section>
  </div>
</div>

<!-- Modal Tambah Testimoni -->
<div class="modal fade" id="modalTambahTestimoni" tabindex="-1" aria-labelledby="modalTambahTestimoniLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="modalTambahTestimoniLabel">Tambah testimoni</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form action="{{ route('admin.testimoni.insert') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="modal-body">
          <div class="jl-form-grid">
            <div class="jl-field span-6">
              <label for="name_tambah" class="form-label">Nama lengkap <span class="req" aria-hidden="true">*</span></label>
              <input type="text" name="name" id="name_tambah" class="form-control" placeholder="Nama pemberi testimoni" required>
            </div>
            <div class="jl-field span-6">
              <span class="form-label d-block">Rating bintang <span class="req" aria-hidden="true">*</span></span>
              <div class="rating-star-options pt-1">
                <input type="radio" id="star5_tambah" name="rating" value="5" checked />
                <label for="star5_tambah" title="5 Bintang"><i class="bi bi-star-fill"></i></label>
                <input type="radio" id="star4_tambah" name="rating" value="4" />
                <label for="star4_tambah" title="4 Bintang"><i class="bi bi-star-fill"></i></label>
                <input type="radio" id="star3_tambah" name="rating" value="3" />
                <label for="star3_tambah" title="3 Bintang"><i class="bi bi-star-fill"></i></label>
                <input type="radio" id="star2_tambah" name="rating" value="2" />
                <label for="star2_tambah" title="2 Bintang"><i class="bi bi-star-fill"></i></label>
                <input type="radio" id="star1_tambah" name="rating" value="1" />
                <label for="star1_tambah" title="1 Bintang"><i class="bi bi-star-fill"></i></label>
              </div>
            </div>
            <div class="jl-field">
              <label for="image_profile_tambah" class="form-label">Foto profil pelanggan</label>
              <input type="file" name="image_profile" id="image_profile_tambah" class="form-control" accept="image/*" onchange="previewImageProfileTambah(event)">
              <div id="previewProfileContainerTambah" class="mt-2 d-none">
                <img id="imageProfilePreviewTambah" src="#" alt="Preview" class="rounded-circle border" style="width: 64px; height: 64px; object-fit: cover;">
              </div>
            </div>
            <div class="jl-field">
              <label for="review_tambah" class="form-label">Ulasan / pesan testimoni <span class="req" aria-hidden="true">*</span></label>
              <textarea name="review" id="review_tambah" class="form-control" rows="4" placeholder="Tuliskan testimoni atau review dari penghuni..." required></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan testimoni</button>
        </div>
      </form>
    </div>
  </div>
</div>

@foreach($testimonis as $item)
  <div class="modal fade" id="modalEditTestimoni{{ $item->id }}" tabindex="-1" aria-labelledby="modalEditTestimoniLabel{{ $item->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="modalEditTestimoniLabel{{ $item->id }}">Edit testimoni: {{ $item->name }}</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form action="{{ route('admin.testimoni.update', $item->id) }}" method="POST" enctype="multipart/form-data">
          @csrf
          @method('PUT')
          <div class="modal-body">
            <div class="jl-form-grid">
              <div class="jl-field span-6">
                <label for="name_edit_{{ $item->id }}" class="form-label">Nama lengkap <span class="req" aria-hidden="true">*</span></label>
                <input type="text" name="name" id="name_edit_{{ $item->id }}" class="form-control" value="{{ $item->name }}" required>
              </div>
              <div class="jl-field span-6">
                <span class="form-label d-block">Rating bintang <span class="req" aria-hidden="true">*</span></span>
                <div class="rating-star-options pt-1">
                  <input type="radio" id="star5_edit_{{ $item->id }}" name="rating" value="5" {{ $item->rating == 5 ? 'checked' : '' }} />
                  <label for="star5_edit_{{ $item->id }}" title="5 Bintang"><i class="bi bi-star-fill"></i></label>
                  <input type="radio" id="star4_edit_{{ $item->id }}" name="rating" value="4" {{ $item->rating == 4 ? 'checked' : '' }} />
                  <label for="star4_edit_{{ $item->id }}" title="4 Bintang"><i class="bi bi-star-fill"></i></label>
                  <input type="radio" id="star3_edit_{{ $item->id }}" name="rating" value="3" {{ $item->rating == 3 ? 'checked' : '' }} />
                  <label for="star3_edit_{{ $item->id }}" title="3 Bintang"><i class="bi bi-star-fill"></i></label>
                  <input type="radio" id="star2_edit_{{ $item->id }}" name="rating" value="2" {{ $item->rating == 2 ? 'checked' : '' }} />
                  <label for="star2_edit_{{ $item->id }}" title="2 Bintang"><i class="bi bi-star-fill"></i></label>
                  <input type="radio" id="star1_edit_{{ $item->id }}" name="rating" value="1" {{ $item->rating == 1 ? 'checked' : '' }} />
                  <label for="star1_edit_{{ $item->id }}" title="1 Bintang"><i class="bi bi-star-fill"></i></label>
                </div>
              </div>
              <div class="jl-field">
                <label for="image_profile_edit_{{ $item->id }}" class="form-label">Ganti foto profil (opsional)</label>
                <input type="file" name="image_profile" id="image_profile_edit_{{ $item->id }}" class="form-control" accept="image/*" onchange="previewImageProfileEdit(event, {{ $item->id }})">
                <div class="mt-2">
                  @if($item->image_profile)
                    <small class="d-block text-muted mb-1">Foto saat ini:</small>
                    <img id="imageProfilePreviewEdit{{ $item->id }}" src="{{ asset('storage/' . $item->image_profile) }}" alt="Preview" class="rounded-circle border" style="width: 64px; height: 64px; object-fit: cover;">
                  @else
                    <div id="previewProfileContainerEdit{{ $item->id }}" class="d-none">
                      <img id="imageProfilePreviewEdit{{ $item->id }}" src="#" alt="Preview" class="rounded-circle border" style="width: 64px; height: 64px; object-fit: cover;">
                    </div>
                  @endif
                </div>
              </div>
              <div class="jl-field">
                <label for="review_edit_{{ $item->id }}" class="form-label">Ulasan / pesan testimoni <span class="req" aria-hidden="true">*</span></label>
                <textarea name="review" id="review_edit_{{ $item->id }}" class="form-control" rows="4" required>{{ $item->review }}</textarea>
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

  <div class="modal fade" id="modalDeleteTestimoni{{ $item->id }}" tabindex="-1" aria-labelledby="modalDeleteTestimoniLabel{{ $item->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="modalDeleteTestimoniLabel{{ $item->id }}">Hapus testimoni?</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <p class="text-muted mb-0">Yakin ingin menghapus ulasan dari <strong class="text-dark">{{ $item->name }}</strong>?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <form action="{{ route('admin.testimoni.delete', $item->id) }}" method="POST" class="m-0">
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
  function previewImageProfileTambah(event) {
    const input = event.target;
    const previewContainer = document.getElementById('previewProfileContainerTambah');
    const imagePreview = document.getElementById('imageProfilePreviewTambah');
    if (input.files && input.files[0]) {
      const reader = new FileReader();
      reader.onload = function(e) {
        imagePreview.src = e.target.result;
        previewContainer.classList.remove('d-none');
      };
      reader.readAsDataURL(input.files[0]);
    } else {
      previewContainer.classList.add('d-none');
    }
  }

  function previewImageProfileEdit(event, id) {
    const input = event.target;
    const imagePreview = document.getElementById(`imageProfilePreviewEdit${id}`);
    const previewContainer = document.getElementById(`previewProfileContainerEdit${id}`);
    if (input.files && input.files[0]) {
      const reader = new FileReader();
      reader.onload = function(e) {
        if (imagePreview) imagePreview.src = e.target.result;
        if (previewContainer) previewContainer.classList.remove('d-none');
      };
      reader.readAsDataURL(input.files[0]);
    }
  }

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, function(ch) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[ch];
    });
  }

  document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('admin-search-testimoni');
    const tbody = document.getElementById('testimoni-tbody');
    let searchTimeout = null;

    const urlParams = new URLSearchParams(window.location.search);
    const modalToOpen = urlParams.get('open_modal');
    if (modalToOpen && /^modal(Edit|Delete)Testimoni\d+$/.test(modalToOpen)) {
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
          window.location.href = `{{ route('admin.testimoni.index') }}?search=${encodeURIComponent(searchInput.value.trim())}&open_modal=${encodeURIComponent(modalId)}`;
        }
      });

      searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
          fetch(`{{ route('admin.testimoni.search.ajax') }}?search=${encodeURIComponent(query)}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
          })
          .then(r => r.json())
          .then(res => {
            tbody.innerHTML = '';
            const items = res.data || [];
            if (items.length === 0) {
              tbody.innerHTML = `<tr><td colspan="4" class="text-center text-muted py-5">Data testimoni tidak ditemukan.</td></tr>`;
              return;
            }
            items.forEach(item => {
              const safeId = parseInt(item.id, 10) || 0;
              const safeName = escapeHtml(item.name);
              const safeRating = Math.max(1, Math.min(5, parseInt(item.rating, 10) || 5));

              let profileHtml = '';
              if (item.image_profile) {
                const safeImg = escapeHtml(String(item.image_profile).replace(/^\/+/, ''));
                profileHtml = `<img src="{{ asset('storage') }}/${safeImg}" alt="${safeName}" class="rounded-circle border" style="width: 36px; height: 36px; object-fit: cover;">`;
              } else {
                const initial = item.name ? escapeHtml(String(item.name).charAt(0).toUpperCase()) : '?';
                profileHtml = `<span class="jl-avatar-sm">${initial}</span>`;
              }

              let starsHtml = '';
              for (let i = 1; i <= 5; i++) {
                starsHtml += `<i class="bi ${i <= safeRating ? 'bi-star-fill' : 'bi-star text-muted opacity-25'}"></i>`;
              }
              starsHtml += `<span class="ms-1 text-dark fw-semibold tabular-nums">(${safeRating}/5)</span>`;

              const rawReview = String(item.review || '');
              const reviewSnippet = rawReview
                ? (rawReview.length > 85 ? `"${escapeHtml(rawReview.substring(0, 85))}..."` : `"${escapeHtml(rawReview)}"`)
                : '—';

              const tr = document.createElement('tr');
              tr.innerHTML = `
                <td><div class="d-flex align-items-center gap-3">${profileHtml}<div class="jl-cell-title">${safeName}</div></div></td>
                <td class="text-nowrap"><div class="text-warning fs-8 d-inline-flex align-items-center gap-1">${starsHtml}</div></td>
                <td><span class="jl-cell-sub">${reviewSnippet}</span></td>
                <td class="text-end text-nowrap">
                  <div class="jl-row-actions">
                    <button type="button" class="jl-link-action" data-bs-toggle="modal" data-bs-target="#modalEditTestimoni${safeId}"><i class="bi bi-pencil-square"></i> Edit</button>
                    <button type="button" class="jl-link-action is-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteTestimoni${safeId}"><i class="bi bi-trash3"></i> Hapus</button>
                  </div>
                </td>
              `;
              tbody.appendChild(tr);
            });
          })
          .catch(err => console.error('Error Live Search Testimoni:', err));
        }, 250);
      });
    }
  });
</script>
@endpush

@endsection
