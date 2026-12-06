@extends('admin.layout')
@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard')

@section('content')

{{-- Kartu Statistik --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #0d6efd !important;">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-primary bg-opacity-10 p-3">
                    <i class="bi bi-geo-alt-fill text-primary fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Destinasi</div>
                    <div class="fs-3 fw-bold text-primary">{{ number_format($totalDestinasi) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #198754 !important;">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-success bg-opacity-10 p-3">
                    <i class="bi bi-star-fill text-success fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Rata-rata Rating</div>
                    <div class="fs-3 fw-bold text-success">{{ number_format($rataRating, 2) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #198754 !important;">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-success bg-opacity-10 p-3">
                    <i class="bi bi-gift text-success fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Destinasi Gratis</div>
                    <div class="fs-3 fw-bold text-success">{{ number_format($destinasiGratis) }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #fd7e14 !important;">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-warning bg-opacity-10 p-3">
                    <i class="bi bi-people-fill text-warning fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Akun</div>
                    <div class="fs-3 fw-bold text-warning">{{ number_format($totalAkun) }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- Tabel destinasi terbaru --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history me-1"></i> Destinasi Terbaru</span>
                <a href="{{ route('admin.wisata.index') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Nama</th><th>Kota</th><th>Kategori</th><th class="text-center">Rating</th><th class="text-end">Harga</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($destinasiTerbaru as $d)
                        <tr>
                            <td class="fw-semibold">{{ $d->nama }}</td>
                            <td>{{ $d->kota }}</td>
                            <td>{{ $d->kategori }}</td>
                            <td class="text-center"><span class="badge bg-primary">★ {{ number_format($d->rating,1) }}</span></td>
                            <td class="text-end">
                                @if ($d->harga === 0)
                                    <span class="badge bg-success">Gratis</span>
                                @else
                                    Rp {{ number_format($d->harga,0,',','.') }}
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Profil segmen --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-diagram-3 me-1"></i> Profil Segmen K-Means
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Label</th><th class="text-center">Jml</th><th class="text-center">Rating</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($clusterProfiles as $cp)
                        <tr>
                            <td style="font-size:.78rem;">{{ $cp->label }}</td>
                            <td class="text-center">{{ $cp->jumlah }}</td>
                            <td class="text-center">{{ number_format($cp->rating_rata2,2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Shortcut aksi --}}
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-lightning me-1"></i> Aksi Cepat</div>
            <div class="card-body d-grid gap-2">
                <a href="{{ route('admin.wisata.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Destinasi Baru
                </a>
                <a href="{{ route('admin.akun.create') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-person-plus me-1"></i> Tambah Akun Baru
                </a>
            </div>
        </div>
    </div>
</div>

@endsection
