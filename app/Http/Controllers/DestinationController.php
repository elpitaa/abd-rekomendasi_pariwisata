<?php

namespace App\Http\Controllers;

use App\Models\ClusterProfile;
use App\Models\Destination;
use Illuminate\Http\Request;

class DestinationController extends Controller
{
    public function index(Request $request)
    {
        $mulai = microtime(true);   // pengukur waktu komputasi
        // Validasi parameter filter
        $request->validate([
            'q'          => 'nullable|string|max:255',
            'kota'       => 'nullable|string|max:100',
            'kategori'   => 'nullable|string|max:100',
            'harga_min'  => 'nullable|integer|min:0',
            'harga_max'  => 'nullable|integer|min:0',
            'rating_min' => 'nullable|numeric|between:0,5',
            'sort'       => 'nullable|in:rating_desc,harga_asc,harga_desc,nama_asc',
        ]);

        // Ambil nilai filter
        $f = [
            'q'          => $request->input('q'),
            'kota'       => $request->input('kota'),
            'kategori'   => $request->input('kategori'),
            // Gunakan filled() tidak cocok untuk 0, cek dengan !== null
            'harga_min'  => $request->input('harga_min') !== null && $request->input('harga_min') !== ''
                                ? (int) $request->input('harga_min') : null,
            'harga_max'  => $request->input('harga_max') !== null && $request->input('harga_max') !== ''
                                ? (int) $request->input('harga_max') : null,
            'rating_min' => $request->input('rating_min') !== null && $request->input('rating_min') !== ''
                                ? (float) $request->input('rating_min') : null,
        ];
        $sort = $request->input('sort', 'rating_desc');

        // Query dasar dengan scope filter
        $baseQuery = Destination::query()->filter($f);

        // --- $stats: statistik dari SELURUH hasil filter ---
        $statsData = (clone $baseQuery)->selectRaw(
            'COUNT(*) as total, AVG(rating) as avg_rating, AVG(harga) as avg_harga'
        )->first();

        $stats = [
            'total'      => (int) $statsData->total,
            'avg_rating' => round((float) $statsData->avg_rating, 2),
            'avg_harga'  => (int) round((float) $statsData->avg_harga),
        ];

        // --- $mapPoints dan $tanpaKoordinat dari SELURUH hasil filter ---
        $allFiltered = (clone $baseQuery)->get();

        $mapPoints = $allFiltered
            ->whereNotNull('lat')
            ->whereNotNull('lon')
            ->map(fn($d) => [
                'id'          => $d->id,
                'nama'        => $d->nama,
                'kota'        => $d->kota,
                'kategori'    => $d->kategori,
                'pengalaman'  => $d->pengalaman,
                'deskripsi'   => $d->deskripsi,
                'durasi'      => $d->durasi,
                'range_budget'  => $d->range_budget,
                'cluster_label' => $d->cluster_label,
                'harga'       => $d->harga,
                'rating'      => $d->rating,
                'lat'         => (float) $d->lat,
                'lon'         => (float) $d->lon,
            ])
            ->values()
            ->toArray();

        $tanpaKoordinat = $allFiltered->whereNull('lat')->count();

        // --- $top3: skor rekomendasi dari SELURUH hasil filter ---
        // Nilai global untuk normalisasi rating
        $minRatingTabel = (float) Destination::min('rating');
        $maxRatingTabel = (float) Destination::max('rating');
        $rentangRating  = $maxRatingTabel - $minRatingTabel;

        // Harga tertinggi di HASIL FILTER
        $hargaTertinggi = $allFiltered->max('harga');

        $kataKunci = Destination::tokenisasiQuery((string) $f['q']);

        $scored = $allFiltered->map(function ($d) use ($kataKunci, $minRatingTabel, $rentangRating, $hargaTertinggi) {
            // Normalisasi rating
            $ratingNorm = $rentangRating > 0
                ? ($d->rating - $minRatingTabel) / $rentangRating
                : 1.0;

            // Nilai hemat
            $hemat = $hargaTertinggi > 0
                ? 1 - ($d->harga / $hargaTertinggi)
                : 1.0;

            // Hitung skor
            if (!empty($kataKunci)) {
                // Kecocokan = proporsi kata kunci yang muncul di nama dan deskripsi.
                // Kata yang muncul di nama diberi bobot lebih besar.
                $namaLower = mb_strtolower($d->nama);
                $teksLower = mb_strtolower((string) $d->deskripsi);
                $cocok = 0.0;
                foreach ($kataKunci as $kata) {
                    if (str_contains($namaLower, $kata)) {
                        $cocok += 1.0;
                    } elseif (str_contains($teksLower, $kata)) {
                        $cocok += 0.7;
                    }
                }
                $kecocokan = min(1.0, $cocok / count($kataKunci));
                $skor = 0.5 * $ratingNorm + 0.4 * $kecocokan + 0.1 * $hemat;
            } else {
                $skor = 0.9 * $ratingNorm + 0.1 * $hemat;
            }

            $d->_skor = $skor;
            return $d;
        });

        // Urutkan: skor desc, rating desc, harga asc, nama asc
        $top3 = $scored
            ->sortBy([
                fn($a, $b) => $b->_skor <=> $a->_skor,
                fn($a, $b) => $b->rating  <=> $a->rating,
                fn($a, $b) => $a->harga   <=> $b->harga,
                fn($a, $b) => $a->nama    <=> $b->nama,
            ])
            ->take(3)
            ->values()
            ->map(fn($d, $idx) => [
                'peringkat'     => $idx + 1,
                'id'            => $d->id,
                'nama'          => $d->nama,
                'kota'          => $d->kota,
                'kategori'      => $d->kategori,
                'pengalaman'    => $d->pengalaman,
                'deskripsi'     => $d->deskripsi,
                'harga'         => $d->harga,
                'rating'        => $d->rating,
                'cluster_label' => $d->cluster_label,
                'skor'          => round($d->_skor, 2),
            ])
            ->values()
            ->toArray();

        // --- $destinations: paginate hasil filter ---
        $sortedQuery = clone $baseQuery;
        match ($sort) {
            'harga_asc'   => $sortedQuery->orderBy('harga')->orderBy('nama'),
            'harga_desc'  => $sortedQuery->orderByDesc('harga')->orderBy('nama'),
            'nama_asc'    => $sortedQuery->orderBy('nama'),
            default       => $sortedQuery->orderByDesc('rating')->orderBy('nama'),
        };

        $destinations = $sortedQuery->paginate(12)->withQueryString();

        // --- Data grafik dari SELURUH hasil filter ---

        // Grafik 1: Bar — rata-rata rating per kota
        $grafikRatingKota = $allFiltered
            ->groupBy('kota')
            ->map(fn($grup) => round($grup->avg('rating'), 2))
            ->sortKeys()
            ->toArray();

        // Grafik 2: Doughnut — jumlah destinasi per range_budget
        $grafikBudget = $allFiltered
            ->groupBy('range_budget')
            ->map(fn($grup) => $grup->count())
            ->toArray();

        // Grafik 3: Scatter — harga vs rating, dikelompokkan per cluster_label
        $grafikScatter = $allFiltered
            ->groupBy('cluster_label')
            ->map(fn($grup) => $grup->map(fn($d) => [
                'x'    => $d->harga,
                'y'    => $d->rating,
                'nama' => $d->nama,
            ])->values()->toArray())
            ->toArray();

        // --- Profil segmen K-Means ---
        $clusterProfiles = ClusterProfile::orderBy('cluster')->get();

        // --- Dropdown data ---
        $kotaList     = Destination::distinct()->orderBy('kota')->pluck('kota');
        $kategoriList = Destination::distinct()->orderBy('kategori')->pluck('kategori');

        // --- $filterAktif ---
        $filterAktif = collect(['q', 'kota', 'kategori', 'harga_min', 'harga_max', 'rating_min'])
            ->contains(fn($key) => $f[$key] !== null && $f[$key] !== '');

        // Waktu komputasi total satu request (ms), ditampilkan di halaman & dicatat ke log
        $waktuMs = round((microtime(true) - $mulai) * 1000, 1);
        \Log::info('waktu_komputasi', ['q' => $f['q'], 'hasil' => $stats['total'], 'ms' => $waktuMs]);

        return view('destinations.index', compact(
            'waktuMs',
            'destinations',
            'stats',
            'kotaList',
            'kategoriList',
            'filterAktif',
            'mapPoints',
            'tanpaKoordinat',
            'top3',
            'f',
            'sort',
            'grafikRatingKota',
            'grafikBudget',
            'grafikScatter',
            'clusterProfiles',
        ));
    }
}
