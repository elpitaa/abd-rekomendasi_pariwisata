@extends('admin.layout')
@section('title', isset($user) ? 'Edit Akun' : 'Tambah Akun')
@section('page-title', isset($user) ? 'Edit Akun' : 'Tambah Akun Baru')

@section('content')

<div class="row justify-content-center">
<div class="col-lg-6">
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-{{ isset($user) ? 'pencil' : 'person-plus' }} me-1"></i>
        {{ isset($user) ? 'Edit Akun: ' . $user->username : 'Form Tambah Akun' }}
    </div>
    <div class="card-body">
        <form method="POST"
              action="{{ isset($user) ? route('admin.akun.update', $user) : route('admin.akun.store') }}">
            @csrf
            @if (isset($user)) @method('PUT') @endif

            {{-- Username --}}
            <div class="mb-3">
                <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                <input type="text" name="username"
                       class="form-control @error('username') is-invalid @enderror"
                       value="{{ old('username', $user->username ?? '') }}"
                       placeholder="Masukkan username unik">
                @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            {{-- Nama tampil --}}
            <div class="mb-3">
                <label class="form-label fw-semibold">Nama Tampil</label>
                <input type="text" name="name"
                       class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $user->name ?? '') }}"
                       placeholder="(Opsional) Nama lengkap">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            {{-- Password --}}
            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Password
                    @if (isset($user))
                        <small class="text-muted fw-normal">(kosongkan jika tidak diubah)</small>
                    @else
                        <span class="text-danger">*</span>
                    @endif
                </label>
                <div class="input-group">
                    <input type="password" name="password" id="inputPwd"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="Minimal 6 karakter"
                           {{ isset($user) ? '' : 'required' }}>
                    <button type="button" class="btn btn-outline-secondary" id="togglePwd" tabindex="-1">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
                @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>

            {{-- Role --}}
            <div class="mb-4">
                <label class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
                <select name="role" class="form-select @error('role') is-invalid @enderror">
                    <option value="user"  @selected(old('role', $user->role ?? 'user') === 'user')>User</option>
                    <option value="admin" @selected(old('role', $user->role ?? '') === 'admin')>Admin</option>
                </select>
                @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i>
                    {{ isset($user) ? 'Simpan Perubahan' : 'Tambah Akun' }}
                </button>
                <a href="{{ route('admin.akun.index') }}" class="btn btn-outline-secondary px-4">
                    <i class="bi bi-arrow-left me-1"></i> Batal
                </a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

@push('scripts')
<script>
    document.getElementById('togglePwd').addEventListener('click', function () {
        const inp  = document.getElementById('inputPwd');
        const icon = document.getElementById('eyeIcon');
        if (inp.type === 'password') {
            inp.type = 'text';
            icon.classList.replace('bi-eye', 'bi-eye-slash');
        } else {
            inp.type = 'password';
            icon.classList.replace('bi-eye-slash', 'bi-eye');
        }
    });
</script>
@endpush

@endsection
