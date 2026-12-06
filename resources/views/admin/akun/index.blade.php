@extends('admin.layout')
@section('title', 'Kelola Akun')
@section('page-title', 'Kelola Akun Pengguna')

@section('content')

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('admin.akun.create') }}" class="btn btn-sm btn-primary">
        <i class="bi bi-person-plus me-1"></i> Tambah Akun
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-primary">
                <tr>
                    <th>#</th><th>Username</th><th>Nama</th><th class="text-center">Role</th>
                    <th>Email</th><th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                <tr class="{{ $u->id === auth()->id() ? 'table-info' : '' }}">
                    <td class="text-muted">{{ $loop->iteration }}</td>
                    <td class="fw-semibold">
                        {{ $u->username }}
                        @if ($u->id === auth()->id())
                            <span class="badge bg-info text-dark ms-1">Anda</span>
                        @endif
                    </td>
                    <td>{{ $u->name }}</td>
                    <td class="text-center">
                        <span class="badge {{ $u->role === 'admin' ? 'bg-danger' : 'bg-secondary' }}">
                            {{ ucfirst($u->role) }}
                        </span>
                    </td>
                    <td class="text-muted">{{ $u->email }}</td>
                    <td class="text-center">
                        <a href="{{ route('admin.akun.edit', $u) }}" class="btn btn-sm btn-outline-primary py-0 px-2">
                            <i class="bi bi-pencil"></i>
                        </a>
                        @if ($u->id !== auth()->id())
                        <form method="POST" action="{{ route('admin.akun.destroy', $u) }}" class="d-inline"
                              onsubmit="return confirm('Hapus akun {{ addslashes($u->username) }}?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                        @else
                        <button class="btn btn-sm btn-outline-secondary py-0 px-2" disabled title="Tidak dapat menghapus akun aktif">
                            <i class="bi bi-trash"></i>
                        </button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada akun terdaftar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
