<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekomendasi Destinasi Wisata - Budget &amp; Rating</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar-brand { font-weight: 700; letter-spacing: .3px; }
        .card-stats { border-left: 4px solid; }
        .card-stats.total  { border-color: #0d6efd; }
        .card-stats.rating { border-color: #198754; }
        .card-stats.harga  { border-color: #fd7e14; }
        .badge-rating { font-size: .85rem; min-width: 3rem; }
        .table th { white-space: nowrap; }
        .cluster-label { font-size: .78rem; }
        .filter-aktif-banner { border-left: 4px solid #0d6efd; }
        /* Peta */
        #peta { height: 450px; width: 100%; }
        .legenda-peta { background: white; padding: 8px 12px; border-radius: 6px;
                        box-shadow: 0 1px 5px rgba(0,0,0,.3); line-height: 1.8; font-size: .82rem; }
        .legenda-peta i { display: inline-block; width: 12px; height: 12px;
                          border-radius: 50%; margin-right: 6px; vertical-align: middle; }
        /* Panel detail peta */
        .peta-wrap { position: relative; overflow: hidden; }
        #panel-detail { position: absolute; top: 0; right: 0; bottom: 0; width: 330px; max-width: 100%;
                        background: #fff; z-index: 1100; overflow-y: auto; padding: 16px;
                        box-shadow: -3px 0 12px rgba(0,0,0,.25); transform: translateX(100%);
                        visibility: hidden; pointer-events: none;
                        transition: transform .25s ease, visibility .25s; }
        #panel-detail.terbuka { transform: translateX(0); visibility: visible; pointer-events: auto; }
        #panel-detail .tutup { position: absolute; top: 8px; right: 10px; border: 0; background: none;
                               font-size: 1.4rem; line-height: 1; cursor: pointer; color: #6c757d; }
        @media (max-width: 576px) {
            #panel-detail { top: auto; width: 100%; height: 60%; transform: translateY(100%); }
            #panel-detail.terbuka { transform: translateY(0); }
        }
    </style>
</head>
<body>

{{-- ===================== NAVBAR ===================== --}}
<nav class="navbar navbar-dark bg-primary shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <span class="navbar-brand mb-0 h1">
            <i class="bi bi-map me-2"></i>Rekomendasi Destinasi Wisata - Budget &amp; Rating
        </span>
        <div class="d-flex align-items-center gap-2">
            <span class="text-white-50 small d-none d-md-inline">
                <i class="bi bi-person-circle me-1"></i>{{ auth()->user()->name }}
            </span>
            <form method="POST" action="{{ route('logout') }}" class="mb-0">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-left me-1"></i> Logout
                </button>
            </form>
        </div>
    </div>
</nav>

<div class="container my-4">

    {{-- ===================== FORM FILTER ===================== --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-funnel me-1"></i> Filter &amp; Pencarian
            @if ($filterAktif)
                <span class="badge bg-primary ms-2">Filter Aktif</span>
            @endif
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('destinations.index') }}" id="formFilter">
                <div class="row g-3">

                    {{-- Kolom kiri: pencarian teks --}}
                    <div class="col-12">
                        <label class="form-label fw-semibold">Cari Wisata</label>
                        <input type="text" class="form-control" name="q"
                               placeholder="Nama, kategori, atau pengalaman..."
                               value="{{ $f['q'] ?? '' }}">
                    </div>

                    {{-- Kota --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Kota</label>
                        <select class="form-select" name="kota">
                            <option value="">— Semua Kota —</option>
                            @foreach ($kotaList as $kota)
                                <option value="{{ $kota }}" @selected(($f['kota'] ?? '') === $kota)>
                                    {{ $kota }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Kategori --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Kategori</label>
                        <select class="form-select" name="kategori">
                            <option value="">— Semua Kategori —</option>
                            @foreach ($kategoriList as $kat)
                                <option value="{{ $kat }}" @selected(($f['kategori'] ?? '') === $kat)>
                                    {{ $kat }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Rating minimum --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Rating Minimum</label>
                        <select class="form-select" name="rating_min">
                            <option value="">— Semua Rating —</option>
                            @foreach (['4.0', '4.3', '4.5', '4.7', '4.9'] as $r)
                                <option value="{{ $r }}" @selected((string)($f['rating_min'] ?? '') === $r)>
                                    ≥ {{ $r }} ⭐
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Harga min --}}
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Harga Minimum (Rp)</label>
                        <input type="number" class="form-control" name="harga_min" id="hargaMin"
                               min="0" placeholder="0"
                               value="{{ $f['harga_min'] !== null ? $f['harga_min'] : '' }}">
                    </div>

                    {{-- Harga max --}}
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Harga Maksimum (Rp)</label>
                        <input type="number" class="form-control" name="harga_max" id="hargaMax"
                               min="0" placeholder="Tidak terbatas"
                               value="{{ $f['harga_max'] !== null ? $f['harga_max'] : '' }}">
                    </div>

                    {{-- Preset budget --}}
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Preset Budget</label>
                        <select class="form-select" id="presetBudget">
                            <option value="">— Pilih Preset —</option>
                            <option value="0,0">Gratis</option>
                            <option value="1,20000">Murah (s/d Rp 20.000)</option>
                            <option value="20001,75000">Menengah (Rp 20.001–75.000)</option>
                            <option value="75001,">Premium (&gt; Rp 75.000)</option>
                        </select>
                    </div>

                    {{-- Urutkan --}}
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Urutkan</label>
                        <select class="form-select" name="sort">
                            <option value="rating_desc" @selected($sort === 'rating_desc')>Rating Tertinggi</option>
                            <option value="harga_asc"   @selected($sort === 'harga_asc')>Harga Termurah</option>
                            <option value="harga_desc"  @selected($sort === 'harga_desc')>Harga Termahal</option>
                            <option value="nama_asc"    @selected($sort === 'nama_asc')>Nama A–Z</option>
                        </select>
                    </div>

                    {{-- Tombol --}}
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-search me-1"></i> Terapkan
                        </button>
                        <a href="{{ route('destinations.index') }}" class="btn btn-outline-secondary px-4">
                            <i class="bi bi-x-circle me-1"></i> Reset
                        </a>
                    </div>

                </div>{{-- /row --}}
            </form>
        </div>
    </div>

    {{-- ===================== KARTU RINGKASAN ===================== --}}
    <div class="row g-3 mb-4">
        {{-- Jumlah ditemukan --}}
        <div class="col-md-4">
            <div class="card card-stats total shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="fs-1 text-primary"><i class="bi bi-geo-alt-fill"></i></div>
                    <div>
                        <div class="text-muted small">Destinasi Ditemukan</div>
                        <div class="fs-3 fw-bold text-primary">{{ number_format($stats['total']) }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Rata-rata rating --}}
        <div class="col-md-4">
            <div class="card card-stats rating shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="fs-1 text-success"><i class="bi bi-star-fill"></i></div>
                    <div>
                        <div class="text-muted small">Rata-rata Rating</div>
                        <div class="fs-3 fw-bold text-success">
                            {{ $stats['total'] > 0 ? number_format($stats['avg_rating'], 2) : '—' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Rata-rata harga --}}
        <div class="col-md-4">
            <div class="card card-stats harga shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="fs-1 text-warning"><i class="bi bi-cash-coin"></i></div>
                    <div>
                        <div class="text-muted small">Rata-rata Harga Tiket</div>
                        <div class="fs-3 fw-bold text-warning">
                            @if ($stats['total'] > 0)
                                Rp {{ number_format($stats['avg_harga'], 0, ',', '.') }}
                            @else
                                —
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Waktu komputasi --}}
    <div class="text-muted small mb-3">
        <i class="bi bi-stopwatch"></i>
        Waktu komputasi halaman ini: <strong>{{ number_format($waktuMs, 1, ',', '.') }} ms</strong>
        untuk {{ number_format($stats['total']) }} hasil
    </div>

    {{-- ===================== PETA ===================== --}}
    @php
        $jumlahTitik  = count($mapPoints);
        $labelSumber  = $filterAktif ? 'hasil filter' : 'semua destinasi';
    @endphp
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-semibold">
                <i class="bi bi-map me-1"></i> Peta Sebaran Destinasi
            </span>
            <span class="text-muted small">
                Menampilkan <strong>{{ number_format($jumlahTitik) }}</strong> titik wisata
                ({{ $labelSumber }})
                @if ($tanpaKoordinat > 0)
                    &mdash; <span class="text-warning fw-semibold">{{ number_format($tanpaKoordinat) }} destinasi tidak memiliki koordinat valid</span>
                @endif
            </span>
        </div>
        <div class="card-body p-0">
            @if ($jumlahTitik === 0)
                <div class="text-center text-muted py-5">
                    <i class="bi bi-geo-alt fs-2 d-block mb-2"></i>
                    Tidak ada titik wisata untuk filter ini.
                </div>
            @else
                <div class="peta-wrap">
                    <div id="peta"></div>
                    <div id="panel-detail" aria-live="polite">
                        <button type="button" class="tutup" id="panel-tutup" aria-label="Tutup">&times;</button>
                        <span class="badge mb-2" id="pd-kategori"></span>
                        <h5 class="fw-bold mb-1" id="pd-nama"></h5>
                        <div class="text-muted small mb-3"><i class="bi bi-geo-alt"></i> <span id="pd-kota"></span></div>
                        <div class="d-flex gap-2 mb-3 flex-wrap">
                            <span class="badge text-bg-warning" id="pd-rating"></span>
                            <span class="badge text-bg-success" id="pd-harga"></span>
                            <span class="badge text-bg-secondary" id="pd-durasi"></span>
                        </div>
                        <div class="small mb-2"><strong>Pengalaman:</strong> <span id="pd-pengalaman"></span></div>
                        <div class="small mb-2"><strong>Segmen:</strong> <span id="pd-cluster"></span></div>
                        <p class="small mb-3" id="pd-deskripsi"></p>
                        <a class="btn btn-sm btn-outline-primary w-100" id="pd-gmaps" target="_blank" rel="noopener">
                            <i class="bi bi-map"></i> Buka di Google Maps
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if ($jumlahTitik > 0)
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    (function () {
        // --- Data dari PHP ---
        const mapPoints   = @json($mapPoints);
        const filterAktif = @json($filterAktif);

        // --- Warna per kategori ---
        const warnaKategori = {
            'Taman Hiburan'       : '#e63946',
            'Budaya'              : '#8e44ad',
            'Cagar Alam'          : '#2e8b57',
            'Bahari'              : '#1d70b8',
            'Pusat Perbelanjaan'  : '#f4a261',
            'Tempat Ibadah'       : '#e9c46a',
        };
        const warnaDefault = '#6c757d';

        function getWarna(kategori) {
            return warnaKategori[kategori] ?? warnaDefault;
        }

        function formatHarga(harga) {
            if (harga === 0) return 'Gratis';
            return 'Rp' + harga.toLocaleString('id-ID');
        }

        // --- Inisialisasi peta ---
        const peta = L.map('peta', { preferCanvas: true });
        window.peta = peta;

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            maxZoom: 19,
        }).addTo(peta);

        // --- Panel detail ---
        const panel = document.getElementById('panel-detail');
        L.DomEvent.disableClickPropagation(panel);
        L.DomEvent.disableScrollPropagation(panel);
        let markerTerpilih = null;
        const gayaNormal = { radius: 7, color: '#ffffff', weight: 1.5 };
        const gayaPilih  = { radius: 11, color: '#212529', weight: 3 };

        function isi(id, teks) { document.getElementById(id).textContent = teks; }

        function bukaDetail(p, marker, tanpaPan) {
            if (markerTerpilih) markerTerpilih.setStyle(gayaNormal);
            markerTerpilih = marker;
            marker.setStyle(gayaPilih);
            marker.bringToFront();

            const badge = document.getElementById('pd-kategori');
            badge.textContent = p.kategori;
            badge.style.backgroundColor = getWarna(p.kategori);
            isi('pd-nama', p.nama);
            isi('pd-kota', p.kota);
            isi('pd-rating', '★ ' + parseFloat(p.rating).toFixed(1));
            isi('pd-harga', formatHarga(p.harga));
            isi('pd-durasi', p.durasi ? p.durasi + ' menit' : 'Durasi -');
            isi('pd-pengalaman', p.pengalaman || '-');
            isi('pd-cluster', p.cluster_label || '-');
            isi('pd-deskripsi', p.deskripsi || 'Belum ada deskripsi untuk tempat ini.');
            document.getElementById('pd-gmaps').href =
                'https://www.google.com/maps/search/?api=1&query=' + p.lat + ',' + p.lon;

            panel.classList.add('terbuka');
            if (!tanpaPan) {
                peta.panTo([p.lat, p.lon], { animate: true });
                if (window.innerWidth > 576) peta.panBy([165, 0], { animate: true });
            }
        }

        function tutupDetail() {
            panel.classList.remove('terbuka');
            if (markerTerpilih) markerTerpilih.setStyle(gayaNormal);
            markerTerpilih = null;
        }

        document.getElementById('panel-tutup').addEventListener('click', tutupDetail);
        peta.on('click', tutupDetail);
        // Dipanggil saat kartu Top 3 atau baris tabel diklik:
        // gulir ke peta dan terbang ke titik wisata (panel detail TIDAK dibuka).
        window.fokusKeWisata = function (id) {
            const p = mapPoints.find(function (x) { return x.id === id; });
            const marker = window.markerById[id];
            if (!p || !marker) return false;
            document.getElementById('peta').scrollIntoView({ behavior: 'smooth', block: 'center' });
            peta.flyTo([p.lat, p.lon], 15, { animate: true, duration: 0.8 });
            marker.openTooltip();
            return true;
        };

        // --- Tambahkan marker ---
        window.markerById = {};
        const semuaMarker = [];

        mapPoints.forEach(function (p) {
            const warna = getWarna(p.kategori);

            const marker = L.circleMarker([p.lat, p.lon], {
                bubblingMouseEvents: false,
                radius      : 7,
                color       : '#ffffff',
                weight      : 1.5,
                fillColor   : warna,
                fillOpacity : 0.9,
            });

            // Tooltip saat hover
            marker.bindTooltip(
                '<strong>' + p.nama + '</strong><br>' +
                'Harga: ' + formatHarga(p.harga) + '<br>' +
                'Rating: ★ ' + parseFloat(p.rating).toFixed(1),
                { sticky: true }
            );

            // Klik marker -> buka panel detail di sisi kanan peta
            marker.on('click', function (e) {
                L.DomEvent.stopPropagation(e);
                bukaDetail(p, marker);
            });

            marker.addTo(peta);
            window.markerById[p.id] = marker;
            semuaMarker.push(marker);
        });

        // --- Tampilan awal peta ---
        if (filterAktif && semuaMarker.length > 0) {
            // Fit ke batas titik hasil filter
            const grup = L.featureGroup(semuaMarker);
            peta.fitBounds(grup.getBounds().pad(0.05), { maxZoom: 13 });
        } else {
            // Tampilkan seluruh Pulau Jawa
            peta.setView([-7.3, 109.5], 7);
        }

        // --- Legenda kategori ---
        const legenda = L.control({ position: 'bottomright' });
        legenda.onAdd = function () {
            const div = L.DomUtil.create('div', 'legenda-peta');
            div.innerHTML = '<strong>Kategori</strong><br>';
            Object.entries(warnaKategori).forEach(function ([kat, warna]) {
                div.innerHTML +=
                    '<i style="background:' + warna + '"></i>' + kat + '<br>';
            });
            // Kategori lain
            div.innerHTML += '<i style="background:' + warnaDefault + '"></i>Lainnya';
            return div;
        };
        legenda.addTo(peta);
    })();
    </script>
    @endif

    {{-- ===================== TOP 3 REKOMENDASI ===================== --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-1">
            <span class="fw-semibold">
                <i class="bi bi-trophy me-1 text-warning"></i> Top 3 Rekomendasi
            </span>
            <small class="text-muted">
                @if ($filterAktif)
                    berdasarkan filter yang Anda pilih
                @else
                    terbaik secara keseluruhan (belum ada filter)
                @endif
            </small>
        </div>
        <div class="card-body">
            @if (count($top3) === 0)
                <div class="text-center text-muted py-4">
                    <i class="bi bi-emoji-frown fs-3 d-block mb-2"></i>
                    Belum ada rekomendasi untuk filter ini.
                </div>
            @else
                <div class="row g-3">
                    @foreach ($top3 as $item)
                        @php
                            $isTop   = $item['peringkat'] === 1;
                            $medali  = match($item['peringkat']) {
                                1 => ['bg-warning text-dark', '🥇'],
                                2 => ['bg-secondary text-white', '🥈'],
                                3 => ['bg-danger bg-opacity-75 text-white', '🥉'],
                                default => ['bg-light text-dark', '#' . $item['peringkat']],
                            };
                        @endphp
                        <div class="col-md-4">
                            {{-- Card klik: flyTo marker di peta --}}
                            <div class="card h-100 top3-card {{ $isTop ? 'border-warning border-2 shadow' : 'border' }}"
                                 data-id="{{ $item['id'] }}"
                                 role="button"
                                 style="cursor:pointer; transition: box-shadow .15s;">
                                <div class="card-body d-flex flex-column gap-2">

                                    {{-- Baris atas: badge peringkat + nama --}}
                                    <div class="d-flex align-items-start gap-2">
                                        <span class="badge {{ $medali[0] }} fs-6 px-2 py-1 flex-shrink-0">
                                            {{ $medali[1] }} #{{ $item['peringkat'] }}
                                        </span>
                                        <h6 class="mb-0 fw-bold lh-sm">{{ $item['nama'] }}</h6>
                                    </div>

                                    {{-- Kota · Kategori --}}
                                    <div class="text-muted small">
                                        <i class="bi bi-geo-alt me-1"></i>{{ $item['kota'] }}
                                        <span class="mx-1">·</span>
                                        <i class="bi bi-tag me-1"></i>{{ $item['kategori'] }}
                                    </div>

                                    {{-- Pengalaman --}}
                                    @if (!empty($item['pengalaman']))
                                        <div class="text-muted" style="font-size:.78rem; line-height:1.4;">
                                            {{ $item['pengalaman'] }}
                                        </div>
                                    @endif

                                    <hr class="my-1">

                                    {{-- Harga & Rating --}}
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-semibold">
                                            @if ($item['harga'] === 0)
                                                <span class="badge bg-success">Gratis</span>
                                            @else
                                                Rp {{ number_format($item['harga'], 0, ',', '.') }}
                                            @endif
                                        </span>
                                        {{-- Rating menonjol --}}
                                        <span class="badge bg-warning text-dark fs-6 px-2">
                                            ★ {{ number_format($item['rating'], 1) }}
                                        </span>
                                    </div>

                                    {{-- Deskripsi singkat --}}
                                    @if (!empty($item['deskripsi']))
                                        <div class="text-muted mt-1" style="font-size:.78rem; line-height:1.4;">
                                            <i class="bi bi-info-circle me-1"></i>{{ Str::limit($item['deskripsi'], 100) }}
                                        </div>
                                    @endif

                                    {{-- Segmen cluster --}}
                                    <div style="font-size:.75rem;" class="text-muted">
                                        <i class="bi bi-diagram-3 me-1"></i>{{ $item['cluster_label'] }}
                                    </div>

                                    {{-- Skor kecocokan --}}
                                    <div class="mt-auto pt-1">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">Skor Kecocokan</small>
                                            <span class="fw-bold text-primary">{{ number_format($item['skor'], 2) }}</span>
                                        </div>
                                        <div class="progress mt-1" style="height:5px;">
                                            <div class="progress-bar bg-primary"
                                                 style="width:{{ min(100, $item['skor'] * 100) }}%"></div>
                                        </div>
                                    </div>

                                </div>{{-- /card-body --}}
                            </div>
                        </div>
                    @endforeach
                </div>{{-- /row --}}
            @endif
        </div>
    </div>

    <script>
    // Klik card Top 3: flyTo marker di peta jika ada koordinat
    document.querySelectorAll('.top3-card').forEach(function (card) {
        card.addEventListener('mouseenter', function () {
            this.style.boxShadow = '0 4px 16px rgba(13,110,253,.25)';
        });
        card.addEventListener('mouseleave', function () {
            this.style.boxShadow = '';
        });
        card.addEventListener('click', function () {
            const id = parseInt(this.dataset.id, 10);
            if (window.fokusKeWisata) window.fokusKeWisata(id);
        });
    });
    </script>

    {{-- ===================== GRAFIK ===================== --}}
    @if ($stats['total'] > 0)
    <div class="row g-3 mb-4">

        {{-- Grafik 1: Bar — rata-rata rating per kota --}}
        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-semibold small">
                    <i class="bi bi-bar-chart me-1"></i> Rata-rata Rating per Kota
                </div>
                <div class="card-body d-flex align-items-center justify-content-center" style="min-height:260px;">
                    <canvas id="grafikRatingKota"></canvas>
                </div>
            </div>
        </div>

        {{-- Grafik 2: Doughnut — distribusi range_budget --}}
        <div class="col-lg-4 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-semibold small">
                    <i class="bi bi-pie-chart me-1"></i> Distribusi Budget
                </div>
                <div class="card-body d-flex align-items-center justify-content-center" style="min-height:260px;">
                    <canvas id="grafikBudget"></canvas>
                </div>
            </div>
        </div>

        {{-- Grafik 3: Scatter — harga vs rating per cluster --}}
        <div class="col-lg-4 col-md-12">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-semibold small">
                    <i class="bi bi-graph-up-arrow me-1"></i> Harga vs Rating per Segmen
                </div>
                <div class="card-body d-flex align-items-center justify-content-center" style="min-height:260px;">
                    <canvas id="grafikScatter"></canvas>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
    (function () {
        // --- Data dari PHP ---
        const ratingKotaData  = @json($grafikRatingKota);
        const budgetData      = @json($grafikBudget);
        const scatterData     = @json($grafikScatter);

        // --- Palet warna umum ---
        const palet = [
            '#4361ee','#f72585','#4cc9f0','#7209b7','#f4a261',
            '#2e8b57','#e63946','#ffd166','#06d6a0','#118ab2',
        ];

        // =========================================================
        // Grafik 1: Bar — rata-rata rating per kota
        // =========================================================
        const kotaLabels  = Object.keys(ratingKotaData);
        const kotaValues  = Object.values(ratingKotaData);

        if (kotaLabels.length > 0) {
            new Chart(document.getElementById('grafikRatingKota'), {
                type: 'bar',
                data: {
                    labels: kotaLabels,
                    datasets: [{
                        label: 'Rata-rata Rating',
                        data : kotaValues,
                        backgroundColor: kotaLabels.map((_, i) => palet[i % palet.length] + 'cc'),
                        borderColor    : kotaLabels.map((_, i) => palet[i % palet.length]),
                        borderWidth: 1,
                        borderRadius: 4,
                    }],
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: ctx => ' Rating: ' + ctx.parsed.y.toFixed(2),
                            },
                        },
                    },
                    scales: {
                        y: {
                            min: 3.5,
                            max: 5,
                            ticks: { stepSize: 0.5 },
                            title: { display: true, text: 'Rating' },
                        },
                        x: {
                            ticks: {
                                maxRotation: 45,
                                font: { size: 10 },
                            },
                        },
                    },
                },
            });
        }

        // =========================================================
        // Grafik 2: Doughnut — distribusi range_budget
        // =========================================================
        const budgetLabels = Object.keys(budgetData);
        const budgetValues = Object.values(budgetData);

        if (budgetLabels.length > 0) {
            new Chart(document.getElementById('grafikBudget'), {
                type: 'doughnut',
                data: {
                    labels: budgetLabels,
                    datasets: [{
                        data           : budgetValues,
                        backgroundColor: budgetLabels.map((_, i) => palet[i % palet.length] + 'cc'),
                        borderColor    : budgetLabels.map((_, i) => palet[i % palet.length]),
                        borderWidth: 1,
                    }],
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { font: { size: 10 }, padding: 8, boxWidth: 12 },
                        },
                        tooltip: {
                            callbacks: {
                                label: ctx => ' ' + ctx.label + ': ' + ctx.parsed + ' destinasi',
                            },
                        },
                    },
                },
            });
        }

        // =========================================================
        // Grafik 3: Scatter — harga vs rating per cluster_label
        // =========================================================
        const clusterKeys = Object.keys(scatterData);

        if (clusterKeys.length > 0) {
            const scatterDatasets = clusterKeys.map(function (label, i) {
                const warna = palet[i % palet.length];
                return {
                    label          : label,
                    data           : scatterData[label],
                    backgroundColor: warna + '99',
                    borderColor    : warna,
                    pointRadius    : 5,
                    pointHoverRadius: 7,
                };
            });

            new Chart(document.getElementById('grafikScatter'), {
                type: 'scatter',
                data: { datasets: scatterDatasets },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { font: { size: 9 }, padding: 6, boxWidth: 10 },
                        },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    const p = ctx.raw;
                                    const harga = p.x === 0
                                        ? 'Gratis'
                                        : 'Rp' + p.x.toLocaleString('id-ID');
                                    return p.nama + ' — ' + harga + ', ★ ' + parseFloat(p.y).toFixed(1);
                                },
                            },
                        },
                    },
                    scales: {
                        x: {
                            title: { display: true, text: 'Harga (Rp)' },
                            ticks: {
                                callback: v => v === 0 ? 'Gratis' : 'Rp' + (v / 1000).toFixed(0) + 'rb',
                                font: { size: 9 },
                            },
                        },
                        y: {
                            min: 3.5,
                            max: 5,
                            title: { display: true, text: 'Rating' },
                            ticks: { stepSize: 0.5 },
                        },
                    },
                },
            });
        }
    })();
    </script>
    @endif

    {{-- ===================== SEGMEN K-MEANS ===================== --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold small">
            <i class="bi bi-diagram-3 me-1"></i> Segmen Destinasi (K-Means)
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Label Segmen</th>
                        <th class="text-center">Jumlah</th>
                        <th class="text-end">Median Harga</th>
                        <th class="text-center">Rata-rata Rating</th>
                        <th class="text-center">Rata-rata Durasi (mnt)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($clusterProfiles as $cp)
                        <tr>
                            <td>{{ $cp->label }}</td>
                            <td class="text-center">{{ number_format($cp->jumlah) }}</td>
                            <td class="text-end">
                                @if ($cp->harga_median === 0)
                                    <span class="badge bg-success">Gratis</span>
                                @else
                                    Rp {{ number_format($cp->harga_median, 0, ',', '.') }}
                                @endif
                            </td>
                            <td class="text-center">{{ number_format($cp->rating_rata2, 2) }} ⭐</td>
                            <td class="text-center">{{ number_format($cp->durasi_rata2, 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- ===================== TABEL HASIL ===================== --}}
    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">
                <i class="bi bi-table me-1"></i> Daftar Destinasi
            </span>
            @if ($filterAktif)
                <span class="text-muted small">
                    Menampilkan {{ $destinations->firstItem() }}–{{ $destinations->lastItem() }}
                    dari {{ number_format($stats['total']) }} hasil
                </span>
            @else
                <span class="text-muted small">
                    Semua {{ number_format($stats['total']) }} destinasi
                </span>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-primary">
                    <tr>
                        <th>Nama</th>
                        <th>Kota</th>
                        <th>Kategori</th>
                        <th>Pengalaman</th>
                        <th class="text-end">Harga</th>
                        <th class="text-center">Rating</th>
                        <th>Segmen</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($destinations as $d)
                        <tr class="{{ $d->lat !== null ? 'baris-wisata' : '' }}" data-id="{{ $d->id }}"
                            @if ($d->lat !== null) style="cursor:pointer" title="Klik untuk lihat di peta" @endif>
                            <td class="fw-semibold">
                                {{ $d->nama }}
                                @if (!empty($d->deskripsi))
                                    <div class="small text-muted fw-normal">{{ Str::limit($d->deskripsi, 110) }}</div>
                                @endif
                            </td>
                            <td>{{ $d->kota }}</td>
                            <td>{{ $d->kategori }}</td>
                            <td>
                                <small class="text-muted">{{ $d->pengalaman ?? '—' }}</small>
                            </td>
                            <td class="text-end">
                                @if ($d->harga === 0)
                                    <span class="badge bg-success">Gratis</span>
                                @else
                                    Rp {{ number_format($d->harga, 0, ',', '.') }}
                                @endif
                            </td>
                            <td class="text-center">
                                @php
                                    $ratingClass = match(true) {
                                        $d->rating >= 4.7 => 'bg-success',
                                        $d->rating >= 4.3 => 'bg-primary',
                                        $d->rating >= 4.0 => 'bg-warning text-dark',
                                        default            => 'bg-secondary',
                                    };
                                @endphp
                                <span class="badge badge-rating {{ $ratingClass }}">
                                    ⭐ {{ number_format($d->rating, 1) }}
                                </span>
                            </td>
                            <td>
                                <small class="text-muted cluster-label">{{ $d->cluster_label }}</small>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-search fs-3 d-block mb-2"></i>
                                Tidak ada destinasi yang sesuai filter.
                                <a href="{{ route('destinations.index') }}" class="d-block mt-1">Reset filter</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($destinations->hasPages())
            <div class="card-footer bg-white">
                {{ $destinations->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>

</div>{{-- /container --}}

<footer class="text-center text-muted py-4 mt-4 border-top small">
    Sistem Rekomendasi Destinasi Wisata &copy; {{ date('Y') }}
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Preset budget: mengisi harga_min dan harga_max
    document.getElementById('presetBudget').addEventListener('change', function () {
        const val = this.value;
        const minEl = document.getElementById('hargaMin');
        const maxEl = document.getElementById('hargaMax');

        if (!val) return;

        const [min, max] = val.split(',');
        minEl.value = min !== '' ? min : '';
        maxEl.value = max !== '' ? max : '';
    });
</script>


<script>
document.querySelectorAll('tr.baris-wisata').forEach(function (tr) {
    tr.addEventListener('click', function (e) {
        if (e.target.closest('a, button')) return;
        const id = parseInt(this.dataset.id, 10);
        if (window.fokusKeWisata) window.fokusKeWisata(id);
    });
});
</script>
</body>
</html>