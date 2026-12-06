<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClusterProfile;
use App\Models\Destination;
use App\Models\User;
use App\Services\DestinationGeocoder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    // =========================================================
    // DASHBOARD
    // =========================================================
    public function dashboard()
    {
        $totalDestinasi    = Destination::count();
        $totalAkun         = User::count();
        $rataRating        = round((float) Destination::avg('rating'), 2);
        $destinasiGratis   = Destination::where('harga', 0)->count();
        $destinasiTerbaru  = Destination::latest()->take(5)->get();
        $clusterProfiles   = ClusterProfile::orderBy('cluster')->get();

        return view('admin.dashboard', compact(
            'totalDestinasi',
            'totalAkun',
            'rataRating',
            'destinasiGratis',
            'destinasiTerbaru',
            'clusterProfiles',
        ));
    }

    // =========================================================
    // KELOLA WISATA
    // =========================================================
    public function wisataIndex(Request $request)
    {
        $q            = $request->input('q');
        $destinations = Destination::when($q, function ($query) use ($q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('nama', 'like', "%{$q}%")
                        ->orWhere('kota', 'like', "%{$q}%")
                        ->orWhere('kategori', 'like', "%{$q}%")
                        ->orWhere('pengalaman', 'like', "%{$q}%")
                        ->orWhere('deskripsi', 'like', "%{$q}%");
                });
            })
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $kategoriList = Destination::distinct()->orderBy('kategori')->pluck('kategori');

        return view('admin.wisata.index', compact('destinations', 'q', 'kategoriList'));
    }

    public function wisataCreate()
    {
        $kategoriList = Destination::distinct()->orderBy('kategori')->pluck('kategori');
        $kotaList     = Destination::distinct()->orderBy('kota')->pluck('kota');
        return view('admin.wisata.form', compact('kategoriList', 'kotaList'));
    }

    public function wisataStore(Request $request, DestinationGeocoder $geocoder)
    {
        $data = $request->validate([
            'nama'       => 'required|string|max:255',
            'kota'       => 'required|string|max:100',
            'kategori'   => 'required|string|max:100',
            'harga'      => 'required|integer|min:0',
            'rating'     => 'required|numeric|between:1,5',
            'deskripsi'  => 'nullable|string|max:1000',
            'pengalaman' => 'nullable|string|max:255',
        ], [
            'nama.required'     => 'Nama wisata wajib diisi.',
            'kota.required'     => 'Kota wajib diisi.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'harga.required'    => 'Harga wajib diisi.',
            'rating.required'   => 'Rating wajib diisi.',
        ]);

        $coordinates = $geocoder->geocode($data['nama'], $data['kota']);
        $data['lat'] = $coordinates['lat'] ?? null;
        $data['lon'] = $coordinates['lon'] ?? null;

        // Tentukan range_budget otomatis
        $data['range_budget']  = $this->tentukanBudget((int) $data['harga']);
        $data['cluster']       = 0;
        $data['cluster_label'] = 'C0: Murah | Rating Tinggi | Durasi Singkat';
        $data['pca_x']         = 0;
        $data['pca_y']         = 0;
        $data['place_id']      = Destination::max('place_id') + 1;

        Destination::create($data);

        $redirect = redirect()->route('admin.wisata.index');

        return $coordinates
            ? $redirect->with('sukses', 'Destinasi berhasil ditambahkan dan lokasinya ditemukan otomatis.')
            : $redirect->with('peringatan', 'Destinasi berhasil ditambahkan, tetapi lokasinya belum ditemukan. Periksa ejaan nama dan kota, lalu coba edit lagi.');
    }

    public function wisataEdit(Destination $destination)
    {
        $kategoriList = Destination::distinct()->orderBy('kategori')->pluck('kategori');
        $kotaList     = Destination::distinct()->orderBy('kota')->pluck('kota');
        return view('admin.wisata.form', compact('destination', 'kategoriList', 'kotaList'));
    }

    public function wisataUpdate(Request $request, Destination $destination, DestinationGeocoder $geocoder)
    {
        $data = $request->validate([
            'nama'       => 'required|string|max:255',
            'kota'       => 'required|string|max:100',
            'kategori'   => 'required|string|max:100',
            'harga'      => 'required|integer|min:0',
            'rating'     => 'required|numeric|between:1,5',
            'deskripsi'  => 'nullable|string|max:1000',
            'pengalaman' => 'nullable|string|max:255',
        ]);

        $locationChanged = $destination->nama !== $data['nama'] || $destination->kota !== $data['kota'];
        if ($locationChanged || $destination->lat === null || $destination->lon === null) {
            $coordinates = $geocoder->geocode($data['nama'], $data['kota']);
            $data['lat'] = $coordinates['lat'] ?? null;
            $data['lon'] = $coordinates['lon'] ?? null;
        } else {
            $coordinates = ['lat' => $destination->lat, 'lon' => $destination->lon];
        }

        $data['range_budget'] = $this->tentukanBudget((int) $data['harga']);

        $destination->update($data);

        $redirect = redirect()->route('admin.wisata.index');

        return $coordinates
            ? $redirect->with('sukses', 'Destinasi berhasil diperbarui.')
            : $redirect->with('peringatan', 'Destinasi berhasil diperbarui, tetapi lokasinya belum ditemukan. Periksa ejaan nama dan kota, lalu coba edit lagi.');
    }

    public function wisataDestroy(Destination $destination)
    {
        $destination->delete();
        return redirect()->route('admin.wisata.index')
            ->with('sukses', 'Destinasi wisata berhasil dihapus.');
    }

    // =========================================================
    // KELOLA AKUN
    // =========================================================
    public function akunIndex()
    {
        $users = User::orderBy('role')->orderBy('username')->get();
        return view('admin.akun.index', compact('users'));
    }

    public function akunCreate()
    {
        return view('admin.akun.form');
    }

    public function akunStore(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:50|unique:users,username',
            'password' => 'required|string|min:6',
            'role'     => 'required|in:admin,user',
            'name'     => 'nullable|string|max:100',
        ], [
            'username.unique'   => 'Username sudah digunakan.',
            'password.min'      => 'Password minimal 6 karakter.',
        ]);

        User::create([
            'username' => $request->username,
            'name'     => $request->name ?: $request->username,
            'email'    => $request->username . '@wisata.app',
            'password' => Hash::make($request->password),
            'role'     => $request->role,
        ]);

        return redirect()->route('admin.akun.index')
            ->with('sukses', 'Akun berhasil ditambahkan.');
    }

    public function akunEdit(User $user)
    {
        return view('admin.akun.form', compact('user'));
    }

    public function akunUpdate(Request $request, User $user)
    {
        $request->validate([
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'password' => 'nullable|string|min:6',
            'role'     => 'required|in:admin,user',
            'name'     => 'nullable|string|max:100',
        ], [
            'username.unique' => 'Username sudah digunakan.',
            'password.min'    => 'Password minimal 6 karakter.',
        ]);

        $data = [
            'username' => $request->username,
            'name'     => $request->name ?: $request->username,
            'role'     => $request->role,
        ];
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->route('admin.akun.index')
            ->with('sukses', 'Akun berhasil diperbarui.');
    }

    public function akunDestroy(User $user)
    {
        // Proteksi: tidak boleh hapus akun yang sedang login
        if ($user->id === Auth::id()) {
            return back()->withErrors(['hapus' => 'Tidak dapat menghapus akun yang sedang aktif.']);
        }
        // Proteksi: tidak boleh hapus satu-satunya admin
        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['hapus' => 'Tidak dapat menghapus admin terakhir.']);
        }

        $user->delete();
        return redirect()->route('admin.akun.index')
            ->with('sukses', 'Akun berhasil dihapus.');
    }

    // =========================================================
    // HELPER
    // =========================================================
    private function tentukanBudget(int $harga): string
    {
        if ($harga === 0)        return 'Gratis';
        if ($harga <= 20000)     return 'Murah (≤20rb)';
        if ($harga <= 75000)     return 'Menengah (20rb-75rb)';
        return 'Premium (>75rb)';
    }
}
