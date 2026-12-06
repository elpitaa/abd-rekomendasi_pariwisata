<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClusterProfile extends Model
{
    protected $fillable = [
        'cluster',
        'jumlah',
        'harga_median',
        'rating_rata2',
        'durasi_rata2',
        'label',
    ];

    /**
     * Relasi ke destinasi berdasarkan kolom 'cluster'.
     */
    public function destinations(): HasMany
    {
        return $this->hasMany(Destination::class, 'cluster', 'cluster');
    }
}
