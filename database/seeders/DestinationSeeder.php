<?php

namespace Database\Seeders;

use App\Models\Destination;
use Illuminate\Database\Seeder;

class DestinationSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data_wisata_final.csv');
        $f    = fopen($path, 'r');

        // Baca header dan hapus BOM jika ada
        $header = fgetcsv($f, 0, ',', '"', '');
        $header[0] = ltrim($header[0], "\xEF\xBB\xBF");

        while (($row = fgetcsv($f, 0, ',', '"', '')) !== false) {
            $data = array_combine($header, $row);

            // Validasi koordinat dalam rentang Pulau Jawa
            $lat = ($data['lat'] !== '' && $data['lat'] !== null) ? (float) $data['lat'] : null;
            $lon = ($data['lon'] !== '' && $data['lon'] !== null) ? (float) $data['lon'] : null;

            if ($lat !== null && $lon !== null) {
                // Jika di luar rentang Jawa, simpan sebagai NULL
                if ($lat < -9 || $lat > -5 || $lon < 105 || $lon > 113) {
                    $lat = null;
                    $lon = null;
                }
            }

            // Pertahankan deskripsi yang sudah diedit manual lewat admin
            $deskripsiLama = Destination::where('place_id', (int) $data['place_id'])->value('deskripsi');
            $deskripsiCsv  = isset($data['deskripsi']) && $data['deskripsi'] !== '' ? $data['deskripsi'] : null;

            Destination::updateOrCreate(
                ['place_id' => (int) $data['place_id']],
                [
                    'nama'          => $data['nama'],
                    'kota'          => $data['kota'],
                    'kategori'      => $data['kategori'],
                    'pengalaman'    => $data['pengalaman'] !== '' ? $data['pengalaman'] : null,
                    'deskripsi'     => !empty($deskripsiLama) ? $deskripsiLama : $deskripsiCsv,
                    'harga'         => (int) round((float) $data['harga']),
                    'range_budget'  => $data['range_budget'],
                    'rating'        => (float) $data['rating'],
                    'durasi'        => $data['durasi'] !== '' ? (int) round((float) $data['durasi']) : null,
                    'lat'           => $lat,
                    'lon'           => $lon,
                    'cluster'       => (int) $data['cluster'],
                    'cluster_label' => $data['cluster_label'],
                    'pca_x'         => (float) $data['pca_x'],
                    'pca_y'         => (float) $data['pca_y'],
                ]
            );
        }

        fclose($f);
    }
}
