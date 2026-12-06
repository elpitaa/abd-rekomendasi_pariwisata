@extends('admin.layout')
@section('title', isset($destination) ? 'Edit Destinasi' : 'Tambah Destinasi')
@section('page-title', isset($destination) ? 'Edit Destinasi' : 'Tambah Destinasi Baru')

@section('content')

<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-{{ isset($destination) ? 'pencil' : 'plus-circle' }} me-1"></i>
        {{ isset($destination) ? 'Edit: ' . $destination->nama : 'Form Tambah Destinasi' }}
    </div>
    <div class="card-body">
        <form method="POST"
              action="{{ isset($destination) ? route('admin.wisata.update', $destination) : route('admin.wisata.store') }}">
            @csrf
            @if (isset($destination)) @method('PUT') @endif

            <div class="row g-3">
                {{-- Nama --}}
                <div class="col-12">
                    <label class="form-label fw-semibold">Nama Wisata <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control @error('nama') is-invalid @enderror"
                           value="{{ old('nama', $destination->nama ?? '') }}" placeholder="Contoh: Pantai Parangtritis">
                    @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                {{-- Kota --}}
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Kota <span class="text-danger">*</span></label>
                    <input type="text" name="kota" list="kotaSuggest"
                           class="form-control @error('kota') is-invalid @enderror"
                           value="{{ old('kota', $destination->kota ?? '') }}" placeholder="Contoh: Yogyakarta">
                    <datalist id="kotaSuggest">
                        @foreach ($kotaList as $kota)
                            <option value="{{ $kota }}">
                        @endforeach
                    </datalist>
                    @error('kota')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                {{-- Kategori --}}
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                    <input type="text" name="kategori" list="kategoriSuggest"
                           class="form-control @error('kategori') is-invalid @enderror"
                           value="{{ old('kategori', $destination->kategori ?? '') }}" placeholder="Contoh: Bahari">
                    <datalist id="kategoriSuggest">
                        @foreach ($kategoriList as $kat)
                            <option value="{{ $kat }}">
                        @endforeach
                    </datalist>
                    @error('kategori')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                {{-- Harga --}}
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Harga Tiket (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="harga" min="0"
                           class="form-control @error('harga') is-invalid @enderror"
                           value="{{ old('harga', $destination->harga ?? '') }}" placeholder="0 jika gratis">
                    @error('harga')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                {{-- Rating --}}
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Rating (1.0 – 5.0) <span class="text-danger">*</span></label>
                    <input type="number" name="rating" min="1" max="5" step="0.1"
                           class="form-control @error('rating') is-invalid @enderror"
                           value="{{ old('rating', $destination->rating ?? '') }}" placeholder="Contoh: 4.5">
                    @error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                {{-- Pengalaman --}}
                <div class="col-12">
                    <label class="form-label fw-semibold">Tag Pengalaman</label>
                    <input type="text" name="pengalaman"
                           class="form-control @error('pengalaman') is-invalid @enderror"
                           value="{{ old('pengalaman', $destination->pengalaman ?? '') }}"
                           placeholder="Contoh: Adrenalin, Relaksasi, Fotografi">
                    @error('pengalaman')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-geo-alt me-1"></i>
                        Lokasi peta dicari otomatis dari nama wisata dan kota. Pastikan ejaan nama dan kota benar.
                    </div>
                </div>

                {{-- Deskripsi --}}
                <div class="col-12">
                    <label class="form-label fw-semibold">Deskripsi Singkat</label>
                    <textarea name="deskripsi" rows="3"
                              class="form-control @error('deskripsi') is-invalid @enderror"
                              placeholder="Deskripsi singkat tentang wisata ini...">{{ old('deskripsi', $destination->deskripsi ?? '') }}</textarea>
                    @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <hr class="my-4">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i>
                    {{ isset($destination) ? 'Simpan Perubahan' : 'Tambah Destinasi' }}
                </button>
                <a href="{{ route('admin.wisata.index') }}" class="btn btn-outline-secondary px-4">
                    <i class="bi bi-arrow-left me-1"></i> Batal
                </a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

@endsection
