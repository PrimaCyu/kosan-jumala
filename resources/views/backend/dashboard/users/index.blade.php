@extends('backend.dashboard.main')
@section('title', 'Kelola Admin')
@section('content')

<x-admin.page-header title="Kelola Admin" description="Atur akun pengelola operasional dan Super Admin untuk hunian Jumala Living.">
  <x-slot:actions>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahAdmin">
      <i class="bi bi-person-plus"></i> Tambah admin
    </button>
  </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
  <div class="container-fluid">
    @include('backend.dashboard.kosan.kamar.partials.alerts')

    <section class="jl-section">
      <div class="jl-toolbar">
        <div class="jl-toolbar-start">
          <h2 class="jl-section-title">Akun pengelola ({{ $users->total() }})</h2>
        </div>
        <div class="jl-toolbar-end">
          <form action="{{ route('admin.users.index') }}" method="GET" class="d-flex align-items-center gap-2 m-0" role="search">
            <div class="jl-search">
              <i class="bi bi-search"></i>
              <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama atau email…" autocomplete="off" aria-label="Cari akun admin">
            </div>
            @if(request('search'))
              <a href="{{ route('admin.users.index') }}" class="btn btn-light">Reset</a>
            @endif
          </form>
        </div>
      </div>

      <div class="jl-table-wrap">
        <table class="table table-hover jl-table-min-md">
          <thead>
            <tr>
              <th>Nama &amp; email</th>
              <th>Peran</th>
              <th>Cakupan akses</th>
              <th>Terdaftar</th>
              <th class="text-end"><span class="visually-hidden">Aksi</span></th>
            </tr>
          </thead>
          <tbody>
            @forelse($users as $u)
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-3">
                    <span class="jl-avatar-sm">{{ strtoupper(substr($u->name, 0, 1)) }}</span>
                    <div>
                      <div class="jl-cell-title">{{ $u->name }}</div>
                      <div class="jl-cell-sub">{{ $u->email }}</div>
                    </div>
                  </div>
                </td>
                <td>
                  @if($u->isSuperAdmin())
                    <span class="badge badge-subtle-gold">Super Admin</span>
                  @else
                    <span class="badge badge-subtle-primary">Admin Operasional</span>
                  @endif
                </td>
                <td>
                  <span class="fs-8 text-muted">
                    {{ $u->isSuperAdmin() ? 'Akses penuh seluruh modul Jumala Living' : 'Manajemen kamar, booking, profil hunian & testimoni' }}
                  </span>
                </td>
                <td class="text-muted fs-8 tabular-nums text-nowrap">
                  {{ $u->created_at ? $u->created_at->translatedFormat('d M Y') : '—' }}
                </td>
                <td class="text-end text-nowrap">
                  <div class="jl-row-actions">
                    <button type="button" class="jl-link-action" data-bs-toggle="modal" data-bs-target="#modalEditAdmin{{ $u->id }}">
                      <i class="bi bi-pencil-square"></i> Edit
                    </button>
                    @if($u->id !== auth()->id())
                      <button type="button" class="jl-link-action is-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteAdmin{{ $u->id }}" aria-label="Hapus admin {{ $u->name }}">
                        <i class="bi bi-trash3"></i> Hapus
                      </button>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5">
                  <x-admin.empty-state icon="bi-people" title="Belum ada data admin" description="Tidak ditemukan akun pengelola yang sesuai dengan kriteria pencarian." />
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($users->hasPages())
        <div class="jl-pagination">
          <span>Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }} akun</span>
          {{ $users->links('pagination::bootstrap-5') }}
        </div>
      @endif
    </section>
  </div>
</div>

@foreach($users as $u)
  <div class="modal fade" id="modalEditAdmin{{ $u->id }}" tabindex="-1" aria-labelledby="modalEditAdminTitle{{ $u->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title" id="modalEditAdminTitle{{ $u->id }}">Edit admin: {{ $u->name }}</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <form action="{{ route('admin.users.update', $u->id) }}" method="POST">
          @csrf
          @method('PUT')
          <input type="hidden" name="_editing_user_id" value="{{ $u->id }}">
          @php $isEditingThis = (string) old('_editing_user_id') === (string) $u->id; @endphp
          <div class="modal-body">
            <div class="jl-field">
              <label for="edit_user_name_{{ $u->id }}" class="form-label">Nama lengkap <span class="req" aria-hidden="true">*</span></label>
              <input type="text" name="name" id="edit_user_name_{{ $u->id }}" class="form-control" value="{{ $isEditingThis ? old('name', $u->name) : $u->name }}" required>
            </div>
            <div class="jl-field">
              <label for="edit_user_email_{{ $u->id }}" class="form-label">Alamat email <span class="req" aria-hidden="true">*</span></label>
              <input type="email" name="email" id="edit_user_email_{{ $u->id }}" class="form-control" value="{{ $isEditingThis ? old('email', $u->email) : $u->email }}" required>
            </div>
            <div class="jl-field">
              <label for="edit_user_pw_{{ $u->id }}" class="form-label">Password baru</label>
              <input type="password" name="password" id="edit_user_pw_{{ $u->id }}" class="form-control" placeholder="Kosongkan jika tidak diubah">
            </div>
            <div class="jl-field mb-0">
              <label for="edit_user_role_{{ $u->id }}" class="form-label">Peran (role) <span class="req" aria-hidden="true">*</span></label>
              @if($u->id === auth()->id())
                <input type="hidden" name="role" value="{{ $u->role }}">
                <select id="edit_user_role_{{ $u->id }}" class="form-select" disabled>
                  <option value="super_admin" selected>Super Admin (akun sedang login)</option>
                </select>
                <div class="form-text">Peran akun yang sedang login tidak dapat diturunkan.</div>
              @else
                <select name="role" id="edit_user_role_{{ $u->id }}" class="form-select" required>
                  <option value="admin" {{ $u->role === 'admin' ? 'selected' : '' }}>Admin Operasional (Kamar, Booking &amp; Testimoni)</option>
                  <option value="super_admin" {{ $u->role === 'super_admin' ? 'selected' : '' }}>Super Admin (Akses Penuh Pengaturan)</option>
                </select>
              @endif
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

  @if($u->id !== auth()->id())
    <div class="modal fade" id="modalDeleteAdmin{{ $u->id }}" tabindex="-1" aria-labelledby="modalDeleteAdminTitle{{ $u->id }}" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title" id="modalDeleteAdminTitle{{ $u->id }}">Hapus akun admin?</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="text-muted mb-0">Akun <strong class="text-dark">{{ $u->name }}</strong> akan dihapus secara permanen.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
            <form action="{{ route('admin.users.destroy', $u->id) }}" method="POST" class="m-0">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-danger">Hapus</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  @endif
@endforeach

<div class="modal fade" id="modalTambahAdmin" tabindex="-1" aria-labelledby="modalTambahAdminTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="modalTambahAdminTitle">Tambah administrator baru</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form action="{{ route('admin.users.store') }}" method="POST">
        @csrf
        <input type="hidden" name="_creating_user" value="1">
        <div class="modal-body">
          <div class="jl-field">
            <label for="add_user_name" class="form-label">Nama lengkap <span class="req" aria-hidden="true">*</span></label>
            <input type="text" name="name" id="add_user_name" class="form-control" placeholder="Contoh: Pengelola Jumala" value="{{ old('_creating_user') ? old('name') : '' }}" required>
          </div>
          <div class="jl-field">
            <label for="add_user_email" class="form-label">Alamat email <span class="req" aria-hidden="true">*</span></label>
            <input type="email" name="email" id="add_user_email" class="form-control" placeholder="admin@jumalaliving.com" value="{{ old('_creating_user') ? old('email') : '' }}" required>
          </div>
          <div class="jl-field">
            <label for="add_user_pw" class="form-label">Password <span class="req" aria-hidden="true">*</span></label>
            <input type="password" name="password" id="add_user_pw" class="form-control" placeholder="Minimal 8 karakter" required>
          </div>
          <div class="jl-field mb-0">
            <label for="add_user_role" class="form-label">Peran (role) <span class="req" aria-hidden="true">*</span></label>
            <select name="role" id="add_user_role" class="form-select" required>
              <option value="admin" selected>Admin Operasional (Kamar, Booking &amp; Testimoni)</option>
              <option value="super_admin">Super Admin (Akses Penuh Pengaturan)</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan admin</button>
        </div>
      </form>
    </div>
  </div>
</div>

@endsection
