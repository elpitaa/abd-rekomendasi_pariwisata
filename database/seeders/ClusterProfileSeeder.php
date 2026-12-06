<?php

namespace Database\Seeders;

use App\Models\ClusterProfile;
use Illuminate\Database\Seeder;

class ClusterProfileSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('profil_cluster.csv');
        $f    = fopen($path, 'r');

        // Baca header dan hapus BOM jika ada
        $header = fgetcsv($f, 0, ',', '"', '');
        $header[0] = ltrim($header[0], "\xEF\xBB\xBF");

        while (($row = fgetcsv($f, 0, ',', '"', '')) !== false) {
            $data = array_combine($header, $row);

            ClusterProfile::updateOrCreate(
                ['cluster' => (int) $data['cluster']],
                [
                    'jumlah'       => (int) round((float) $data['jumlah']),
                    'harga_median' => (int) round((float) $data['harga_median']),
                    'rating_rata2' => (float) $data['rating_rata2'],
                    'durasi_rata2' => (float) $data['durasi_rata2'],
                    'label'        => $data['label'],
                ]
            );
        }

        fclose($f);
    }
}
