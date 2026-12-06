<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Destination extends Model
{
    protected $fillable = [
        'place_id',
        'nama',
        'kota',
        'kategori',
        'pengalaman',
        'deskripsi',
        'harga',
        'range_budget',
        'rating',
        'durasi',
        'lat',
        'lon',
        'cluster',
        'cluster_label',
        'pca_x',
        'pca_y',
    ];

    protected $casts = [
        'rating' => 'float',
        'harga'  => 'integer',
    ];

    /**
     * Relasi ke profil cluster berdasarkan kolom 'cluster'.
     */
    public function clusterProfile(): BelongsTo
    {
        return $this->belongsTo(ClusterProfile::class, 'cluster', 'cluster');
    }


    /**
     * Daftar kata hubung yang tidak berguna untuk pencarian.
     */
    public const STOPWORDS = [
        'yang', 'dan', 'di', 'ke', 'dari', 'untuk', 'dengan', 'juga', 'wah', 'ini', 'itu', 'atau',
        'ada', 'bisa', 'cocok', 'sangat', 'agak', 'cari', 'carikan', 'tempat', 'wisata', 'yg', 'dg',
        'pada', 'karena', 'serta', 'saya', 'aku', 'mau', 'ingin', 'dong', 'deh', 'sih', 'banget',
    ];

    /**
     * Ubah kalimat pencarian jadi kata kunci: huruf kecil, hapus tanda baca,
     * buang akhiran "-nya" (tempatnya -> tempat), buang stopword, buang duplikat.
     */
    public static function tokenisasiQuery(string $q): array
    {
        $q = mb_strtolower(trim($q));
        $kata = preg_split('/[^\p{L}\p{N}]+/u', $q, -1, PREG_SPLIT_NO_EMPTY);

        $hasil = [];
        foreach ($kata as $k) {
            if (mb_strlen($k) > 4 && str_ends_with($k, 'nya')) {
                $k = mb_substr($k, 0, -3);
            }
            if (mb_strlen($k) < 2 || in_array($k, self::STOPWORDS, true)) {
                continue;
            }
            $hasil[$k] = true;
        }
        return array_keys($hasil);
    }

    /**
     * Scope filter multi-kriteria (semua opsional).
     * Nilai 0 pada harga_min/harga_max dianggap valid.
     */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        // Pencarian teks bebas: "wah tempatnya indah dan juga bersih" -> kata kunci [indah, bersih]
        // Kata hubung dibuang, lalu baris yang namanya ATAU deskripsinya memuat SALAH SATU kata kunci diambil (OR).
        // Urutan relevansi dihitung di controller (makin banyak kata cocok, makin atas).
        $kataKunci = self::tokenisasiQuery((string) ($f['q'] ?? ''));
        if (!empty($kataKunci)) {
            $query->where(function (Builder $sub) use ($kataKunci) {
                foreach ($kataKunci as $kata) {
                    $sub->orWhere(function (Builder $kataQuery) use ($kata) {
                        $kataQuery->where('nama', 'like', "%{$kata}%")
                            ->orWhere('deskripsi', 'like', "%{$kata}%");
                    });
                }
            });
        }

        // Filter kota sama persis
        if (!empty($f['kota'])) {
            $query->where('kota', $f['kota']);
        }

        // Filter kategori sama persis
        if (!empty($f['kategori'])) {
            $query->where('kategori', $f['kategori']);
        }

        // Rentang harga — nilai 0 valid, periksa !== null
        if ($f['harga_min'] !== null) {
            $query->where('harga', '>=', $f['harga_min']);
        }
        if ($f['harga_max'] !== null) {
            $query->where('harga', '<=', $f['harga_max']);
        }

        // Rating minimal
        if ($f['rating_min'] !== null) {
            $query->where('rating', '>=', $f['rating_min']);
        }

        return $query;
    }
}
