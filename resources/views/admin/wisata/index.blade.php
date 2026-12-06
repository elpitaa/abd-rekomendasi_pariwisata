@extends('admin.layout')
@section('title', 'Kelola Destinasi')
@section('page-title', 'Kelola Destinasi Wisata')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" action="{{ route('admin.wisata.index') }}" class="d-flex gap-2">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama, kota, kategori..." value="{{ $q ?? '' }}" style="width:260px;">
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
        @if ($q)
            <a href="{{ route('admin.wisata.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i></a>
        @endif
    </form>
    <a href="{{ route('admin.wisata.create') }}" class="btn btn-sm btn-primary">
        <i class="bi bi-plus-circle me-1"></i> Tambah Destinasi
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle mb-0 small">
            <thead class="table-primary">
                <tr>
                    <th>#</th><th>Nama</th><th>Kota</th><th>Kategori</th>
                    <th class="text-center">Rating</th><th class="text-end">Harga</th>
                    <th>Deskripsi</th><th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($destinations as $d)
                <tr>
                    <td class="text-muted">{{ $destinations->firstItem() + $loop->index }}</td>
                    <td class="fw-semibold">{{ $d->nama }}</td>
                    <td>{{ $d->kota }}</td>
                    <td><span class="badge bg-secondary">{{ $d->kategori }}</span></td>
                    <td class="text-center"><span class="badge bg-primary">★ {{ number_format($d->rating,1) }}</span></td>
                    <td class="text-end">
                        @if ($d->harga === 0)
                            <span class="badge bg-success">Gratis</span>
                        @else
                            Rp {{ number_format($d->harga,0,',','.') }}
                        @endif
                    </td>
                    <td class="text-muted" style="max-width:200px; overflow:hidden; white-space:nowrap; text-overflow:ellipsis;">
                        {{ $d->deskripsi ?? '—' }}
                    </td>
                    <td class="text-center">
                        <a href="{{ route('admin.wisata.edit', $d) }}" class="btn btn-xs btn-outline-primary btn-sm py-0 px-2">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.wisata.destroy', $d) }}" class="d-inline"
                              onsubmit="return confirm('Hapus destinasi {{ addslashes($d->nama) }}?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-xs btn-outline-danger btn-sm py-0 px-2">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada destinasi ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($destinations->hasPages())
    <div class="card-footer bg-white">
        {{ $destinations->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

@endsection
